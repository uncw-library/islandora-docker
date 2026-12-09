<?php

namespace Drupal\uncw_captions\Plugin\Action;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\islandora\Plugin\Action\AbstractGenerateDerivativeMediaFile;

/**
 * Emits a "Generate Derivative" event that produces a WebVTT caption track.
 *
 * Same shape as the stock Islandora derivative generators (see
 * GenerateVideoDerivative / GenerateOCRDerivativeFile): the action runs on a
 * media (the Service File), sends its file URL to the queue, and tells Alpaca
 * where to PUT the result. Here the destination is a route that appends a
 * track to the media's own media_track field, instead of creating a new media.
 *
 * @Action(
 *   id = "generate_vtt_derivative",
 *   label = @Translation("Generate WebVTT captions for Media track"),
 *   type = "media"
 * )
 */
class GenerateVttDerivative extends AbstractGenerateDerivativeMediaFile {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    $config = parent::defaultConfiguration();
    $config['queue'] = 'islandora-connector-whisper';
    $config['mimetype'] = 'text/vtt';
    $config['args'] = '';
    $config['path'] = '[date:custom:Y]-[date:custom:m]/[media:mid]-captions.vtt';
    $config['destination_field_name'] = 'field_track';
    $config['track_label'] = 'Whisper (auto-generated)';
    $config['track_srclang'] = 'en';
    return $config;
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);

    // The parent only lists file/image fields; this plugin needs a media_track
    // field.
    $map = $this->entityFieldManager->getFieldMapByFieldType('media_track');
    $names = array_keys($map['media'] ?? []);
    $form['destination_field_name']['#options'] = array_combine($names, $names);
    $form['destination_field_name']['#description'] = $this->t('Media track field that receives the caption file.');

    $form['mimetype']['#description'] = $this->t('text/vtt');
    $form['track_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Track label'),
      '#default_value' => $this->configuration['track_label'],
      '#required' => TRUE,
      '#description' => $this->t('Label shown in the player CC menu. A track with the same label and language is replaced on regeneration; other tracks are kept.'),
    ];
    $form['track_srclang'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Track language'),
      '#default_value' => $this->configuration['track_srclang'],
      '#required' => TRUE,
      '#description' => $this->t('Language code of the captions (e.g. en). Must match the transcriber WHISPER_LANGUAGE.'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['track_label'] = $form_state->getValue('track_label');
    $this->configuration['track_srclang'] = $form_state->getValue('track_srclang');
  }

  /**
   * {@inheritdoc}
   */
  protected function generateData(EntityInterface $entity) {
    $data = parent::generateData($entity);
    $data['destination_uri'] = Url::fromRoute('uncw_captions.attach_track', [
      'media' => $entity->id(),
      'srclang' => $this->configuration['track_srclang'],
      'label' => $this->configuration['track_label'],
    ])->setAbsolute()->toString();
    return $data;
  }

}
