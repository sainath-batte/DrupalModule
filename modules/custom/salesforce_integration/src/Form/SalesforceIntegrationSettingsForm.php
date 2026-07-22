<?php

namespace Drupal\salesforce_integration\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\key\KeyRepositoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a settings form for Salesforce Integration.
 */
class SalesforceIntegrationSettingsForm extends ConfigFormBase {

  /**
   * The key repository.
   *
   * @var \Drupal\key\KeyRepositoryInterface
   */
  protected $keyRepository;

  /**
   * Constructs the settings form.
   */
  public function __construct(KeyRepositoryInterface $key_repository) {
    $this->keyRepository = $key_repository;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('key.repository')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'salesforce_integration_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['salesforce_integration.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('salesforce_integration.settings');

    $form['connection'] = [
      '#type' => 'details',
      '#title' => $this->t('Salesforce connection'),
      '#open' => TRUE,
    ];

    $form['connection']['consumer_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Client ID'),
      '#default_value' => $config->get('consumer_key'),
      '#description' => $this->t('Store this in a Drupal Key if available.'),
    ];

    $form['connection']['consumer_secret'] = [
      '#type' => 'password',
      '#title' => $this->t('Client secret'),
      '#default_value' => $config->get('consumer_secret'),
      '#description' => $this->t('Stored as configuration value; prefer a Drupal Key entity for production.'),
    ];

    $form['connection']['token_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Token URL'),
      '#default_value' => $config->get('token_url') ?: 'https://login.salesforce.com/services/oauth2/token',
      '#required' => TRUE,
    ];

    $form['connection']['oauth_scope'] = [
      '#type' => 'textfield',
      '#title' => $this->t('OAuth scope'),
      '#default_value' => $config->get('oauth_scope') ?: 'refresh_token api',
    ];

    $form['sync'] = [
      '#type' => 'details',
      '#title' => $this->t('Synchronization'),
      '#open' => TRUE,
    ];

    $form['sync']['enable_user_sync'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable user synchronization'),
      '#default_value' => $config->get('enable_user_sync'),
    ];

    $form['sync']['enable_custom_sync'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable custom data synchronization'),
      '#default_value' => $config->get('enable_custom_sync'),
    ];

    $form['sync']['batch_size'] = [
      '#type' => 'number',
      '#title' => $this->t('Batch size'),
      '#default_value' => $config->get('batch_size') ?: 25,
      '#min' => 1,
      '#max' => 200,
    ];

    $form['sync']['mappings'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Custom mappings'),
      '#default_value' => $config->get('mappings') ?: "user:email|Contact:Email\nnode:title|Case:Subject",
      '#description' => $this->t('One mapping per line, format: source|destination. Example: user:mail|Contact:Email.'),
    ];

    $form['advanced'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced and security'),
      '#open' => FALSE,
    ];

    $form['advanced']['use_key_service'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use Drupal Key service for credentials'),
      '#default_value' => $config->get('use_key_service') ?: TRUE,
    ];

    $form['advanced']['key_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Key ID'),
      '#default_value' => $config->get('key_id'),
      '#description' => $this->t('Optional key ID for storing the client secret securely.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('salesforce_integration.settings');
    $config->set('consumer_key', $form_state->getValue('consumer_key'));
    $config->set('consumer_secret', $form_state->getValue('consumer_secret'));
    $config->set('token_url', $form_state->getValue('token_url'));
    $config->set('oauth_scope', $form_state->getValue('oauth_scope'));
    $config->set('enable_user_sync', $form_state->getValue('enable_user_sync'));
    $config->set('enable_custom_sync', $form_state->getValue('enable_custom_sync'));
    $config->set('batch_size', $form_state->getValue('batch_size'));
    $config->set('mappings', $form_state->getValue('mappings'));
    $config->set('use_key_service', $form_state->getValue('use_key_service'));
    $config->set('key_id', $form_state->getValue('key_id'));
    $config->save();

    parent::submitForm($form, $form_state);
  }

}
