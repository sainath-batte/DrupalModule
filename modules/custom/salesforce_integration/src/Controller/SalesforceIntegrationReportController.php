<?php

namespace Drupal\salesforce_integration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provides a simple report page for Salesforce integration activity.
 */
class SalesforceIntegrationReportController extends ControllerBase {

  /**
   * Builds the report page.
   */
  public function report(): array {
    $build = [];
    $build['intro'] = [
      '#markup' => '<p>' . $this->t('Recent sync activity and API events are logged in the Drupal watchdog logs.') . '</p>',
    ];

    $build['table'] = [
      '#type' => 'table',
      '#header' => [$this->t('Category'), $this->t('Details')],
      '#rows' => [
        [$this->t('OAuth2'), $this->t('Token requests should be made through the service layer and logged by the logger channel.')],
        [$this->t('Sync'), $this->t('User sync and mappings are executed via the batch service and cron hooks.')],
        [$this->t('Extensibility'), $this->t('Hook implementations can add additional mappings via hook_salesforce_integration_map().')],
      ],
    ];

    return $build;
  }

}
