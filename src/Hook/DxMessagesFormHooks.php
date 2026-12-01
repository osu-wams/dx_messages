<?php

declare(strict_types=1);

namespace Drupal\dx_messages\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations to alter forms.
 */
class DxMessagesFormHooks {

  /**
   * Implements hook_form_alter().
   */
  #[Hook('form_alter')]
  public function formAlter(&$form, FormStateInterface $form_state, $form_id): void {
    if ($form_id === 'node_messages_form' || $form_id === 'node_messages_edit_form') {
      $form['field_messages_response_id']['widget'][0]['value']['#attributes']['disabled'] = 'disabled';
    }
  }

}
