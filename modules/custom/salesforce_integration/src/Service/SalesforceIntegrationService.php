<?php

namespace Drupal\salesforce_integration\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\key\KeyRepositoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;

/**
 * Service for Salesforce OAuth2 and synchronization operations.
 */
class SalesforceIntegrationService {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;

  /**
   * The key repository.
   *
   * @var \Drupal\key\KeyRepositoryInterface
   */
  protected $keyRepository;

  /**
   * Constructs the service.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    LoggerChannelFactoryInterface $logger_factory,
    EntityTypeManagerInterface $entity_type_manager,
    ClientInterface $http_client,
    ModuleHandlerInterface $module_handler,
    KeyRepositoryInterface $key_repository
  ) {
    $this->configFactory = $config_factory;
    $this->loggerFactory = $logger_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->httpClient = $http_client;
    $this->moduleHandler = $module_handler;
    $this->keyRepository = $key_repository;
  }

  /**
   * Returns the configured Salesforce credentials.
   */
  public function getCredentials(): array {
    $config = $this->configFactory->get('salesforce_integration.settings');
    $credentials = [
      'client_id' => $config->get('consumer_key'),
      'client_secret' => $config->get('consumer_secret'),
      'token_url' => $config->get('token_url'),
      'scope' => $config->get('oauth_scope') ?: 'refresh_token api',
      'key_id' => $config->get('key_id'),
      'use_key_service' => (bool) $config->get('use_key_service'),
    ];

    if ($credentials['use_key_service'] && $credentials['key_id']) {
      $key = $this->keyRepository->getKey($credentials['key_id']);
      if ($key) {
        $credentials['client_secret'] = $key->getKeyValue();
      }
      else {
        $this->loggerFactory->get('salesforce_integration')->warning('Unable to load Salesforce key with ID @id.', ['@id' => $credentials['key_id']]);
      }
    }

    return $credentials;
  }

  /**
   * Performs an OAuth2 token request.
   */
  public function requestAccessToken(): array {
    $credentials = $this->getCredentials();
    $options = [
      'form_params' => [
        'grant_type' => 'client_credentials',
        'client_id' => $credentials['client_id'],
        'client_secret' => $credentials['client_secret'],
        'scope' => $credentials['scope'],
      ],
    ];

    try {
      $response = $this->httpClient->post($credentials['token_url'], $options);
      $body = json_decode((string) $response->getBody(), TRUE);
      $this->loggerFactory->get('salesforce_integration')->info('Salesforce token request succeeded.');
      return $body;
    }
    catch (RequestException $e) {
      $this->loggerFactory->get('salesforce_integration')->error('Salesforce token request failed: @message', ['@message' => $e->getMessage()]);
      return [];
    }
  }

  /**
   * Synchronizes Drupal users to Salesforce.
   */
  public function syncUsers(): array {
    $config = $this->configFactory->get('salesforce_integration.settings');
    if (!$config->get('enable_user_sync')) {
      return [];
    }

    $storage = $this->entityTypeManager->getStorage('user');
    $users = $storage->loadMultiple();
    $result = [];

    foreach ($users as $user) {
      $payload = [
        'email' => $user->getEmail(),
        'name' => $user->getDisplayName(),
      ];
      $result[] = ['uid' => $user->id(), 'payload' => $payload];
    }

    $this->loggerFactory->get('salesforce_integration')->info('User sync queued for @count users.', ['@count' => count($result)]);
    return $result;
  }

  /**
   * Retrieves custom mappings from configuration.
   */
  public function getCustomMappings(): array {
    $config = $this->configFactory->get('salesforce_integration.settings');
    $raw = $config->get('mappings') ?: '';
    $mappings = [];

    foreach (explode("\n", $raw) as $line) {
      $line = trim($line);
      if ($line === '' || str_contains($line, '|') === FALSE) {
        continue;
      }
      [$source, $destination] = explode('|', $line, 2);
      $mappings[] = ['source' => trim($source), 'destination' => trim($destination)];
    }

    return $mappings;
  }

  /**
   * Invokes hook implementations for entity mapping extensions.
   */
  public function invokeMappingHooks($entity_type, array $entity): array {
    $results = [];
    foreach ($this->moduleHandler->getImplementations('salesforce_integration_map') as $module) {
      $function = $module . '_salesforce_integration_map';
      if (function_exists($function)) {
        $results[] = $function($entity_type, $entity);
      }
    }
    return $results;
  }

  /**
   * Executes batch sync operation.
   */
  public function runBatchSync(): array {
    $results = [];
    $results['users'] = $this->syncUsers();
    $results['mappings'] = $this->getCustomMappings();

    $this->loggerFactory->get('salesforce_integration')->info('Batch sync completed.');
    return $results;
  }

}
