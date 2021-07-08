<?php

namespace Drupal\siasa_core\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;
use Drupal\node\Entity\Node;

/**
 * Class GenerateBoxesForm.
 *
 * @package Drupal\siasa_core\Form
 */
class GenerateBoxesForm extends FormBase {


  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'generate_boxes_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['client'] = array(
      '#type' => 'entity_autocomplete',
      '#target_type' => 'user',
    );
    $form['delete_node'] = array(
      '#type' => 'submit',
      '#value' => $this->t('Generar'),
    );

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $userIdx = $form_state->getValue('client');
    $user = User::load($userIdx);

    $rangesx = $user->get('field_rango_de_etiquetas')->getValue();

    $ranges = [];
    $ranges[] = $user;

    $nodes_by_user = \Drupal::entityQuery('node')
      ->condition('uid', $user->id())
      ->condition('type', 'caja')
      ->execute();
    
    foreach($rangesx as $rangex) {
      if (intval($rangex['target_id']) >= 19370) {
        $p = \Drupal\paragraphs\Entity\Paragraph::load($rangex['target_id']);
        $lower_limit = ltrim($p->get('field_valore_desde')->first()->getValue()['value'], "0");
        $upper_limit = ltrim($p->get('field_valore_hasta')->first()->getValue()['value'], "0");
        $counter = 210477;
        for ($i = 507802; $i<=$upper_limit; $i++) {
          $titulo_id = '';
          if ($i < 100000) {
            $titulo_id = "0" . $i;
          }
          else {
            if ($i >= 500000 && $i <= 599999) {
              $titulo_id = "0" . $i;
            }
            else {
              $titulo_id = $i;
            }
          }
          if (!in_array($titulo_id, $nodes_by_user)) {
            $box_exists = \Drupal::entityQuery('node')->condition('field_id', $titulo_id)->execute();
            if (empty($box_exists)) {
              $node = Node::create([
                'type' => 'caja',
                'field_id' => $titulo_id,
                'title' => $titulo_id,
                'uid' => $user->id(),
                'field_cliente' => [
                  'target_id' => $user->id()
                ]
              ]);
              $node->save();
            }
          }
        }
      }
    }
  }

}