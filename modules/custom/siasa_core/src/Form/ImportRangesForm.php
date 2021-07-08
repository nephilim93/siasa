<?php

namespace Drupal\siasa_core\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;

/**
 * Class ImportRangesForm.
 *
 * @package Drupal\siasa_core\Form
 */
class ImportRangesForm extends FormBase {


  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'import_ranges_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['client'] = array(
      '#type' => 'entity_autocomplete',
      '#target_type' => 'user',
    );
    $form['csv_file'] = array(
      '#type' => 'managed_file',
      '#title' => t('Archivo CSV'),
      '#upload_validators' => array(
        'file_validate_extensions' => array('csv CSV'),
      ),
    );
    $form['delete_node'] = array(
      '#type' => 'submit',
      '#value' => $this->t('Importar'),
    );

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $userIdx = $form_state->getValue('client');
    $user = User::load($userIdx);

    $fid = reset($form_state->getValue('csv_file'));
    $file = File::load($fid);
    $file_path = file_create_url($file->getFileUri());
    $absolute_path = \Drupal::service('file_system')->realpath(($file->getFileUri()));
    $handle = fopen($absolute_path, "r");

    $ranges = [];
    $ranges[] = $user;
    
    for ($i = 0; $row = fgetcsv($handle ); ++$i) {
      foreach ($row as $key => $value) {
        $paragraph = '';
        $values = explode(';', $value);
        $ranges[] = [
          'type' => $values[1],
          'from' => $values[2],
          'to' => $values[3]
        ];
      }
    }

    fclose($handle);

    $batch = array(
      'title' => t('Agregando Rango...'),
      'operations' => array(
        array(
          '\Drupal\siasa_core\AddRanges::addRangesToUser',
          array($ranges)
        ),
      ),
      'finished' => '\Drupal\siasa_core\AddRanges::addRangesToUserFinishedCallback',
    );

    batch_set($batch);
  }

}