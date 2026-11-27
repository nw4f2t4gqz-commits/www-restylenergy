<?php

use Drupal\Component\Utility\Html;
use Drupal\node\NodeInterface;

if (!class_exists('\Drupal')) {
  throw new RuntimeException('Run this script through Drush after Drupal has bootstrapped.');
}

$storage = \Drupal::entityTypeManager()->getStorage('node');
$path_manager = \Drupal::service('path_alias.manager');
$blog_path = $path_manager->getPathByAlias('/blog');
if (!preg_match('#^/node/(\d+)$#', $blog_path, $matches)) {
  throw new RuntimeException('The imported /blog archive was not found.');
}
$blog = $storage->load($matches[1]);
if (!$blog instanceof NodeInterface || !$blog->hasField('body')) {
  throw new RuntimeException('The imported /blog archive has no body.');
}

$document = Html::load((string) $blog->get('body')->value);
$xpath = new DOMXPath($document);
$images = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " wpb_single_image ")]');
if (!$images || $images->length === 0) {
  throw new RuntimeException('No imported article previews were found in /blog.');
}

$state = \Drupal::state();
$records = $state->get('restylenergy_public_import.records', []);
$count = 0;
foreach ($images as $container) {
  $link = $xpath->query('.//a[.//img]', $container)->item(0);
  $image = $xpath->query('.//img', $container)->item(0);
  $summary = $xpath->query('following-sibling::*[1]/div/div[3]', $container)->item(0);
  if (!$link instanceof DOMElement || !$image instanceof DOMElement || !$summary) {
    throw new RuntimeException('An imported article preview is incomplete.');
  }
  $alias = rtrim($link->getAttribute('href'), '/');
  $path = $path_manager->getPathByAlias($alias);
  if (!preg_match('#^/node/(\d+)$#', $path, $matches)) {
    throw new RuntimeException("Article not found for {$alias}.");
  }
  $node = $storage->load($matches[1]);
  if (!$node instanceof NodeInterface || $node->bundle() !== 'article' || !$node->hasField('field_article_image')) {
    throw new RuntimeException("Expected an article with a preview image field at {$alias}.");
  }
  $changed = FALSE;
  if ($node->get('field_article_image')->isEmpty()) {
    $file = \Drupal::service('entity.repository')->loadEntityByUuid('file', $image->getAttribute('data-entity-uuid'));
    if (!$file instanceof \Drupal\file\FileInterface) {
      throw new RuntimeException("Preview image not found for {$alias}.");
    }
    $node->set('field_article_image', ['target_id' => $file->id(), 'alt' => $image->getAttribute('alt') ?: $node->label()]);
    $changed = TRUE;
  }
  if (trim((string) $node->get('body')->summary) === '') {
    $node->get('body')->summary = trim(preg_replace('/\s+/u', ' ', $summary->textContent));
    $changed = TRUE;
  }
  if (!$changed) {
    continue;
  }
  $record_key = $alias . '/';
  $baseline = $records[$record_key]['revision_id'] ?? NULL;
  $was_import_revision = $baseline !== NULL && (int) $baseline === (int) $node->getRevisionId();
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Doplnění náhledových údajů z importovaného archivu.');
  $node->save();
  if ($was_import_revision && ($records[$record_key]['uuid'] ?? NULL) === $node->uuid()) {
    $records[$record_key]['revision_id'] = (int) $node->getRevisionId();
  }
  $count++;
}
$state->set('restylenergy_public_import.records', $records);
print "Article previews populated: {$count}.\n";
