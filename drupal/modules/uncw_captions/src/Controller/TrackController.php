<?php

namespace Drupal\uncw_captions\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\FileRepositoryInterface;
use Drupal\media\MediaInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Receives a WebVTT file from Alpaca and stores it as a media track.
 */
class TrackController extends ControllerBase {

  /**
   * The media field that holds tracks.
   */
  const TRACK_FIELD = 'field_track';

  public function __construct(
    protected FileRepositoryInterface $fileRepository,
    protected FileSystemInterface $fileSystem,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('file.repository'),
      $container->get('file_system'),
    );
  }

  /**
   * PUT /media/add_track/{media}/{srclang}/{label}.
   *
   * Adds (or replaces, matched on label + language) one track on the media.
   * Saving only changes field_track, not the media source file, so Islandora's
   * hook_media_update does not re-fire derivative reactions (no loop).
   */
  public function attach(MediaInterface $media, string $srclang, string $label, Request $request) {
    $field = self::TRACK_FIELD;
    if (!$media->hasField($field)) {
      throw new BadRequestHttpException("Media does not have a $field field");
    }
    if (!$media->get($field)->access('edit')) {
      throw new AccessDeniedHttpException('You do not have permission to edit the track field');
    }

    $contents = $request->getContent();
    if ($contents === '') {
      // Alpaca can send an empty body as a probe; nothing to store.
      return new Response('<h1>Complete</h1>');
    }
    if (!str_starts_with(ltrim($contents, "\xEF\xBB\xBF"), 'WEBVTT')) {
      throw new BadRequestHttpException('Body is not a WebVTT file');
    }

    $uri = $this->destinationUri($media, $request->headers->get('Content-Location', ''));
    $directory = $this->fileSystem->dirname($uri);
    $this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    $file = $this->fileRepository->writeData($contents, $uri, FileExists::Replace);

    $values = [];
    $had_default = FALSE;
    foreach ($media->get($field)->getValue() as $item) {
      if (($item['label'] ?? NULL) === $label && ($item['srclang'] ?? NULL) === $srclang) {
        continue;
      }
      $had_default = $had_default || !empty($item['default']);
      $values[] = $item;
    }
    $values[] = [
      'target_id' => $file->id(),
      'label' => $label,
      'kind' => 'captions',
      'srclang' => $srclang,
      'default' => $had_default ? 0 : 1,
    ];
    $media->set($field, $values);
    $media->save();

    return new Response('<h1>Complete</h1>');
  }

  /**
   * Validates the Content-Location the action asked for.
   *
   * It must be inside the field's configured upload scheme and contain no
   * path traversal; otherwise fall back to a path derived from the media id.
   */
  protected function destinationUri(MediaInterface $media, string $content_location): string {
    $storage = $this->entityTypeManager()->getStorage('field_storage_config')->load('media.' . self::TRACK_FIELD);
    $scheme = $storage ? $storage->getSetting('uri_scheme') : 'public';
    $content_location = trim($content_location);
    $valid = $content_location !== ''
      && str_starts_with($content_location, $scheme . '://')
      && !str_contains($content_location, '..')
      && preg_match('/\.vtt$/i', $content_location);
    if ($valid) {
      return $content_location;
    }
    return sprintf('%s://%s/%d-captions.vtt', $scheme, date('Y-m'), $media->id());
  }

}
