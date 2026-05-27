<?php declare(strict_types=1);

namespace Fuhr\FraudCheck\Subscriber;

use Shopware\Core\Checkout\Cart\Event\CheckoutOrderPlacedEvent;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderPlacedSubscriber implements EventSubscriberInterface
{
    private const TAG_NAME = 'Potential Fraud';

    public function __construct(
        private readonly EntityRepository $tagRepository,
        private readonly EntityRepository $orderRepository,
        private readonly EntityRepository $customerRepository
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CheckoutOrderPlacedEvent::class => 'onOrderPlaced',
        ];
    }

    public function onOrderPlaced(CheckoutOrderPlacedEvent $event): void
    {
        $context = $event->getContext();
        $orderId = $event->getOrderId();

        $criteria = new Criteria([$orderId]);
        $criteria->addAssociation('billingAddress');
        $criteria->addAssociation('deliveries.shippingOrderAddress');
        $criteria->addAssociation('orderCustomer');

        /** @var OrderEntity|null $order */
        $order = $this->orderRepository->search($criteria, $context)->first();

        if ($order === null || !$this->addressesDiffer($order)) {
            return;
        }

        $tagId = $this->getOrCreateTagId($context);

        $this->orderRepository->update([
            [
                'id' => $order->getId(),
                'tags' => [
                    ['id' => $tagId],
                ],
            ],
        ], $context);

        $customerId = $order->getOrderCustomer()?->getCustomerId();

        if ($customerId !== null) {
            $this->customerRepository->update([
                [
                    'id' => $customerId,
                    'tags' => [
                        ['id' => $tagId],
                    ],
                ],
            ], $context);
        }
    }

    private function addressesDiffer(OrderEntity $order): bool
    {
        $billing = $order->getBillingAddress();
        $delivery = $order->getDeliveries()?->first();
        $shipping = $delivery?->getShippingOrderAddress();

        if ($billing === null || $shipping === null) {
            return false;
        }

        return $billing->getFirstName() !== $shipping->getFirstName()
            || $billing->getLastName() !== $shipping->getLastName()
            || $billing->getStreet() !== $shipping->getStreet()
            || $billing->getZipcode() !== $shipping->getZipcode()
            || $billing->getCity() !== $shipping->getCity()
            || $billing->getCountryId() !== $shipping->getCountryId();
    }

    private function getOrCreateTagId(Context $context): string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('name', self::TAG_NAME));
        $criteria->setLimit(1);

        $existing = $this->tagRepository->searchIds($criteria, $context);

        if ($existing->getTotal() > 0) {
            return (string) $existing->firstId();
        }

        $tagId = Uuid::randomHex();
        $this->tagRepository->create([
            ['id' => $tagId, 'name' => self::TAG_NAME],
        ], $context);

        return $tagId;
    }
}