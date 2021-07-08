<?php

namespace Drupal\siasa_core\Batch;

use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;
use Drupal\node\NodeInterface;

/**
 * Attach Boxes to User Batch.
 *
 *   See https://git.drupalcode.org/project/drupal/blob/8.7.8/core/includes/form.inc#L556-668
 *   for detailed information on batch processing.
 *
 * @package Drupal\siasa_core\Batch
 */
class AttachBoxesUserBatch {

  /**
   * Resave nodes.
   *
   * @param array $chunk
   *   An array of box information data.
   * @param $user
   *   The drupal user.
   * @param array $context
   *   A batch context array.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public static function batchOperation(array $chunk, $user, array &$context) {
    $pisos = [];
    $in_out_destroy = [];
    $racks = [];
    $locations = [];
    $vid = 'piso';
    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid);
    foreach ($terms as $term) {
      $pisos[$term->name] = $term->tid;
    }
    $vid = 'in_out_destroy';
    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid);
    foreach ($terms as $term) {
      $in_out_destroy[$term->name] = $term->tid;
    }
    $vid = 'rack';
    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid);
    foreach ($terms as $term) {
      $racks[$term->name] = $term->tid;
    }
    $vid = 'location';
    $terms =\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vid);
    foreach ($terms as $term) {
      $locations[$term->name] = $term->tid;
    }
    foreach ($chunk as $box) {
      $box_id = $box['box_id'];
      $alternate_code = $box['client_id'];
      $created = strtotime($box['admission']);
      $status = $box['in_out_destroy'];
      $rack = $box['rack'];
      $location = $box['location'];
      $description = $box['description'];
      $floor = '0';
      $status_number = '';
      $rack_number = '';
      $floor_number = '';
      $location_number = '';

      // Verify Term exists otherwise create it
      if (!empty($in_out_destroy[$status])) {
        $status_number = $in_out_destroy[$status];
      }
      else if ($status != '' || $status != null){
        $term = Term::create([
          'name' => $status, 
          'vid' => 'in_out_destroy',
        ]);
        $saved_or_updated = $term->save();
        $status_number = $term->id();
      }
      if (!empty($racks[$rack])) {
        $rack_number = $racks[$rack];
      }
      else if ($rack != '' || $rack != null) {
        $term = Term::create([
          'name' => $rack, 
          'vid' => 'rack',
        ]);
        $saved_or_updated = $term->save();
        $rack_number = $term->id();
        $racks[$rack] = $term->id();
      }
      if (!empty($pisos[$floor])) {
        $floor_number = $pisos[$floor];
      }
      else if ($floor != '' || $floor != null){
        $term = Term::create([
          'name' => $floor, 
          'vid' => 'piso',
        ]);
        $saved_or_updated = $term->save();
        $floor_number = $term->id();
        $pisos[$floor] = $term->id();
      }
      if (!empty($locations[$location])) {
        $location_number = $locations[$location];
      }
      else if ($location != '' || $location != null){
        $term = Term::create([
          'name' => $location, 
          'vid' => 'location',
        ]);
        $saved_or_updated = $term->save();
        $location_number = $term->id();
        $locations[$location] = $term->id();
      }
      /** @var \Drupal\node\Entity\Node $node */
      $box_exists = \Drupal::entityQuery('node')->condition('field_id', $box_id)->execute();
      $node_box = \Drupal::entityTypeManager()->getStorage('node')->loadMultiple($box_exists);
      $node = reset($node_box);
      if ($node instanceof NodeInterface) {
        try {
          $node->title = $box_id;
          $node->field_cliente = [
            'target_id' => $user->id()
          ];
          $node->field_estado = [
            'target_id' => $status_number
          ];
          $node->field_id = $box_id;
          $node->field_id_cliente = $alternate_code;
          if ($location_number != '') {
            $node->field_location = [
              'target_id' => $location_number
            ];
          }
          if ($floor_number != '') {
            $node->field_piso = [
              'target_id' => $floor_number
            ];
          }
          if ($rack_number != '') {
            $node->field_rack = [
              'target_id' => $rack_number
            ];
          }
          $node->uid = $user->id();
          $node->created = $created;
          $node->body = $description;
          $node->save();
          $context['results'][] = $node->id();
          \Drupal::logger('siasa_core')->notice($box_id . " saved.");
        } catch (Exception $e) {
          \Drupal::logger('my_module')->notice($box_id);
        }
      }
    }
  }

  /**
   * Handle batch completion.
   *
   * @param bool $success
   *   TRUE if all batch API tasks were completed successfully.
   * @param array $results
   *   An array of resaved node IDs.
   * @param array $operations
   *   A list of the operations that had not been completed.
   */
  public static function batchFinished($success, array $results, array $operations) {
    $messenger = \Drupal::messenger();

    if ($success) {
      $messenger->addMessage(t('Attached @count boxes.', [
        '@count' => count($results),
      ]));
    }
    else {
      // An error occurred.
      // $operations contains the operations that remained unprocessed.
      $error_operation = reset($operations);
      $message = t('An error occurred while processing %error_operation with arguments: @arguments', [
        '%error_operation' => $error_operation[0],
        '@arguments' => print_r($error_operation[1], TRUE),
      ]);
      $messenger->addError($message);
    }
  }

}
