# Salesforce Integration

This module provides a starter implementation for integrating Drupal with Salesforce using OAuth2.

## Features

- Admin configuration form for Salesforce client ID, client secret, token URL, and OAuth scope.
- Secure storage guidance using Drupal Key.
- User synchronization support.
- Custom mapping definitions for future Salesforce object syncs.
- Cron-based batch sync and hooks for real-time integration points.
- Logging and a simple admin report page.

## Extension points

Developers can add additional entity mappings by implementing:

```php
function mymodule_salesforce_integration_map($entity_type, array $entity) {
  return [
    'entity_type' => $entity_type,
    'entity' => $entity,
  ];
}
```

## Security notes

- Prefer storing credentials in Drupal Key rather than plain configuration.
- Restrict the configuration and reports pages with the provided permissions.
- Review and rotate the Salesforce OAuth credentials regularly.
