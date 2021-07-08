<?php

namespace Drupal\siasa_core;

use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;

class AddRanges {

  public static function addRangesToUser($ranges, &$context) {
    try {
      $message = 'Agregando Rangos...';
      $user = array_shift($ranges);
      $results = array();
      foreach ($ranges as $range) {
        $paragraph = '';
        $paragraph = Paragraph::create([
          'type' => 'rango',
          'field_valore_desde' => $range['from'],
          'field_valore_hasta' => $range['to'],

        ]);
        $paragraph->save();
        $user->field_rango_de_etiquetas[] = [
          'target_id' => $paragraph->id(),
          'target_revision_id' => $paragraph->getRevisionId(),
        ];
        $results[] = $paragraph->id();
      }
      $user->save();

      foreach ($ranges as $range) {
        $lower_limit = ltrim($range['from'], "0");
        $upper_limit = ltrim($range['to'], "0");
        for ($i = $lower_limit; $i<=$upper_limit; $i++) {
          $titulo_id = '';
          if ($i < 100000) {
            $titulo_id = "0" . $i;
          }
          else {
            if ($range['type'] == 'FILEFOLDER') {
              $titulo_id = "0" . $i;
            }
            else {
              $titulo_id = $i;
            }
          }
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
      $context['message'] = $message;
      $context['results'] = $results;
    }
    catch (Exception $e) {
      var_dump($e->getMessage());
    }
  }

  function addRangesToUserFinishedCallback($success, $results, $operations) {
    // The 'success' parameter means no fatal PHP errors were detected. All
    // other error management should be handled using 'results'.
    if ($success) {
      $message = \Drupal::translation()->formatPlural(
        count($results),
        'Primer Rango Agregado.', '@count rangos agregados.'
      );
    }
    else {
      $message = t('Error al procesar.');
    }
    drupal_set_message($message);
  }
}