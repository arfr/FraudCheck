# FraudCheck for Shopware 6

Automatically tags orders where the billing and shipping addresses differ,
so staff can review them for potential fraud before fulfillment.

## Features

- Detects mismatched billing and shipping addresses at checkout
- Adds a `Potential Fraud` tag to the order automatically
- **Adds the same tag to the customer** for repeat-offender visibility
- Tag is reusable and filterable in the Admin order and customer lists
- Zero-config: install, activate, done

## Requirements

- Shopware 6.7.x
- PHP 8.2 or higher

## Installation

```bash
# Place plugin in custom/plugins/FraudCheck
bin/console plugin:refresh
bin/console plugin:install --activate FraudCheck
bin/console cache:clear
```

## Usage

After installation, the plugin runs automatically:

1. Customer places an order with **different** billing and shipping addresses
2. Plugin compares first name, last name, street, zipcode, city, and country
3. If any field differs, the order is tagged with **Potential Fraud**
4. Staff can filter the order list by this tag in the Admin

The tag also appears in the order detail view, making review at-a-glance.

## How it works

The plugin listens to the `CheckoutOrderPlacedEvent`. When the event fires,
it reloads the order from the database with the billing and shipping address
associations, compares them, and attaches the tag via the order repository
if they differ.

Files of interest:

- `src/Subscriber/OrderPlacedSubscriber.php` — event listener and compare logic
- `src/Resources/config/services.xml` — DI registration

## What is NOT flagged

- Orders without a shipping address (e.g. digital-only)
- Orders where addresses match exactly
- Existing orders placed before the plugin was activated

## Roadmap

- Make the tag name configurable via plugin settings
- Optional: score-based detection (different last name weighs more than street)
- Hook into Flow Builder to send mail when tag is set

## License

MIT

## Author

Alexander Fuhr