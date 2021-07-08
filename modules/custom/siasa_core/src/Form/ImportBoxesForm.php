<?php

namespace Drupal\siasa_core\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\user\Entity\User;
use Drupal\file\Entity\File;

/**
 * Imports Boxes form.
 *
 * @package Drupal\siasa_core\Form
 */
class ImportBoxesForm extends FormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * ResaveAllNodesForm constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, MessengerInterface $messenger) {
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('messenger')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'import_boxes_form';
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
    $form['import_boxes'] = array(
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

    $boxes = [];
    
    for ($i = 0; $row = fgetcsv($handle, 1000, "|" ); ++$i) {
      foreach ($row as $key => $value) {
        $box_id = '';
        $client_id = '';
        $rack = '';
        $location = '';
        $admission = '';
        $description = '';
        $in_out_destroy = '';

        $values = explode(';', $value);

        if (!empty($values[0]) && $values[0] != ''){
          $box_id = $values[0];
        }
        if (!empty($values[1]) && $values[1] != ''){
          $client_id = $values[1];
        }
        if (!empty($values[2]) && $values[2] != ''){
          $rack = str_replace('RACK ', '', $values[2]);
        }
        if (!empty($values[3]) && $values[3] != ''){
          $location = $values[3];
        }
        if (!empty($values[4]) && $values[4] != ''){
          $admission = $values[4];
        }
        if (!empty($values[5]) && $values[5] != ''){
          $description = $values[5];
        }
        if (!empty($values[6]) && $values[6] != ''){
          $in_out_destroy = $values[6];
        }
        /*
        $boxes[] = [
          'box_id' => $box_id,
          'client_id' => $client_id,
          'rack' => $rack,
          'location' => $location,
          'admission' => $admission,
          'description' => $description,
          'in_out_destroy' => $in_out_destroy
        ];
        */
        $boxes[] = $box_id;
      }
    }

    fclose($handle);

    $dups = array();
    foreach(array_count_values($boxes) as $val => $c)
    if($c > 1) $dups[] = $val;

    die(var_dump($dups));

    $chunk_size = 250;

    $this->setBatch($boxes, $user, $chunk_size);
    
  }

  /**
   * Adds a new batch.
   *
   * @param array $boxes
   *   The boxes to load.
   * @param $user
   *   The user to attach this boxes to. 
   * @param int $chunk_size
   *   Number of nodes to be processed per batch operation.
   */
  protected function setBatch(array $boxes, $user, $chunk_size) {
    $chunks = array_chunk($boxes, $chunk_size);
    $num_chunks = count($chunks);

    $operations = [];

    for ($i = 0; $i < $num_chunks; $i++) {
      $operations[] = [
        '\Drupal\siasa_core\Batch\AttachBoxesUserBatch::batchOperation',
        [$chunks[$i], $user],
      ];
    }

    $batch = [
      'title' => $this->t('Agregando Cajas'),
      'progress_message' => $this->t('Completadas @current de @total cajas.'),
      'finished' => '\Drupal\siasa_core\Batch\ResaveAllNodesBatch::batchFinished',
      'operations' => $operations,
    ];

    batch_set($batch);
  }

}
