<?php

declare(strict_types=1);

namespace Drupal\zip_field_files\Hook;

use Drupal\Core\Config\Entity\ThirdPartySettingsInterface;
use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Field\EntityReferenceFieldItemList;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Provides form hooks for the module.
 */
final class FormHooks {

  /**
   * Implemeents hook_form_FORM_ID_alter for form_field_config_edit_form_alter.
   *
   * It modifies the
   */
  #[Hook('form_field_config_edit_form_alter')]
  public function formFieldConfigEditFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $form_object = $form_state->getFormObject();
    assert($form_object instanceof EntityFormInterface);
    $entity = $form_object->getEntity();
    if (!$entity instanceof ThirdPartySettingsInterface) {
      return;
    }
    assert($entity instanceof FieldDefinitionInterface);
    if ($entity->getClass() !== EntityReferenceFieldItemList::class && !is_subclass_of($entity->getClass(), EntityReferenceFieldItemList::class)) {
      return;
    }

    $target_type = $entity->getFieldStorageDefinition()
      ->getSetting('target_type');
    if (!in_array($target_type, ['file', 'media'], TRUE)) {
      return;
    }

    // The module currently only supports fields attached to nodes.
    if ($entity->getTargetEntityTypeId() !== 'node') {
      return;
    }

    $settings_form['enabled'] = [
      '#title' => t("Allow download as zip"),
      '#type' => 'checkbox',
      '#default_value' => $entity->getThirdPartySetting('zip_field_files', 'enabled'),
      '#description'  => match($target_type) {
        'file' => t("Enable this to make all the files in the field available for download as a single zip archive."),
        'media' => t("Enable this to make all the files in the referenced media available for download as a single zip archive."),
      },
    ];

    $form['third_party_settings']['zip_field_files'] = $settings_form;

    $form['#entity_builders'][] = [self::class, 'fieldConfigEntityBuilder'];
  }

  /**
   * Entity builder for the node:article entity.
   *
   * It ensures a value is only stored if the setting's enabled.
   */
  public static function fieldConfigEntityBuilder($entity_type, ThirdPartySettingsInterface $entity, array &$form, FormStateInterface $form_state) {
    if (!$form_state->getValue(['third_party_settings', 'zip_field_files', 'enabled'])) {
      $entity->unsetThirdPartySetting('zip_field_files', 'enabled');
    }
  }

}
