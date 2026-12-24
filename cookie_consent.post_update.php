<?php

/**
 * @file
 * Post update functions for the cookie_consent module.
 */

declare(strict_types=1);

use Drupal\Core\Config\FileStorage;
use Drupal\language\ConfigurableLanguageManagerInterface;

/**
 * Plays YouTube videos from youtube-nocookie.com.
 */
function cookie_consent_post_update_youtube_nocookie(): string {
  $config = \Drupal::configFactory()->getEditable('cookie_consent.settings');
  if ($config->get('youtube_nocookie') === NULL) {
    $config->set('youtube_nocookie', TRUE)->save();
  }
  return (string) t('YouTube videos are played from youtube-nocookie.com.');
}

/**
 * Opens the banner only on pages that load Google Tag Manager.
 */
function cookie_consent_post_update_require_google_tag(): string {
  $config = \Drupal::configFactory()->getEditable('cookie_consent.settings');
  if ($config->get('require_google_tag') === NULL) {
    $config->set('require_google_tag', TRUE)->save();
  }
  return (string) t('The banner opens only on pages that load Google Tag Manager.');
}

/**
 * Removes label texts from the settings, they are interface translations now.
 */
function cookie_consent_post_update_label_texts(): string {
  $keys = [
    'close',
    'service_counter',
    'privacy_link',
    'imprint_link',
    'consent_id_label',
    'consent_date_label',
    'table_name',
    'table_service',
    'table_duration',
    'table_description',
    'embed_load',
    'embed_settings',
    'embed_privacy',
    'declaration_provider',
    'declaration_purpose',
    'declaration_cookies',
    'declaration_no_cookies',
  ];
  $config = \Drupal::configFactory()->getEditable('cookie_consent.settings');
  foreach ($keys as $key) {
    $config->clear('texts.' . $key);
  }
  $config->save();

  $languageManager = \Drupal::languageManager();
  if ($languageManager instanceof ConfigurableLanguageManagerInterface) {
    foreach (array_keys($languageManager->getLanguages()) as $langcode) {
      $override = $languageManager->getLanguageConfigOverride($langcode, 'cookie_consent.settings');
      if ($override->isNew()) {
        continue;
      }
      foreach ($keys as $key) {
        $override->clear('texts.' . $key);
      }
      $override->get() === [] ? $override->delete() : $override->save();
    }
  }
  return (string) t('Labels of the banner are translated with the interface translation.');
}

/**
 * Installs the French texts on sites that already have the French language.
 */
function cookie_consent_post_update_french_texts(): string {
  $languageManager = \Drupal::languageManager();
  if (!$languageManager instanceof ConfigurableLanguageManagerInterface || !$languageManager->getLanguage('fr')) {
    return '';
  }
  $source = new FileStorage(\Drupal::service('extension.list.module')->getPath('cookie_consent') . '/config/install/language/fr');
  $configFactory = \Drupal::configFactory();
  foreach ($source->listAll() as $name) {
    $override = $languageManager->getLanguageConfigOverride('fr', $name);
    // Keep existing translations and skip deleted services.
    if ($override->isNew() && !$configFactory->get($name)->isNew()) {
      $override->setData($source->read($name))->save();
    }
  }
  return (string) t('Installed the French texts.');
}

/**
 * Adds the Microsoft Clarity service, disabled, with its translations.
 */
function cookie_consent_post_update_microsoft_clarity(): string {
  $name = 'cookie_consent.service.microsoft_clarity';
  $path = \Drupal::service('extension.list.module')->getPath('cookie_consent') . '/config/install';
  $storage = \Drupal::entityTypeManager()->getStorage('cookie_consent_service');
  if ($storage->load('microsoft_clarity')) {
    return (string) t('The Microsoft Clarity service already exists.');
  }
  $storage->createFromStorageRecord((new FileStorage($path))->read($name))->save();
  $languageManager = \Drupal::languageManager();
  if ($languageManager instanceof ConfigurableLanguageManagerInterface) {
    foreach (['en', 'fr'] as $langcode) {
      if ($languageManager->getLanguage($langcode)) {
        $override = $languageManager->getLanguageConfigOverride($langcode, $name);
        if ($override->isNew()) {
          $override->setData((new FileStorage($path . '/language/' . $langcode))->read($name))->save();
        }
      }
    }
  }
  return (string) t('Added the Microsoft Clarity service (disabled).');
}
