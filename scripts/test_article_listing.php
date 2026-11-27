<?php

use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;

if (!class_exists('\Drupal')) {
  throw new RuntimeException('Run this script through Drush after Drupal has bootstrapped.');
}

$token = 'ArticleListingTest' . bin2hex(random_bytes(6));
$nodes = [];
$term = NULL;
$get = static function (string $path): string {
  $context = stream_context_create(['http' => ['timeout' => 15, 'ignore_errors' => TRUE]]);
  $body = file_get_contents('http://127.0.0.1' . $path, FALSE, $context);
  if ($body === FALSE || !isset($http_response_header[0]) || !str_contains($http_response_header[0], ' 200 ')) {
    throw new RuntimeException("HTTP request failed: {$path}");
  }
  return $body;
};
$check = static function (bool $condition, string $message): void {
  if (!$condition) {
    throw new RuntimeException($message);
  }
};

try {
  $get('/blog');
  $get('/category/fotovoltaika');
  $solar_terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties([
    'vid' => 'energy_categories',
    'name' => 'Fotovoltaika',
  ]);
  if (count($solar_terms) !== 1) {
    throw new RuntimeException('Expected exactly one Fotovoltaika category.');
  }
  $solar = reset($solar_terms);
  $originals = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'article']);
  $image_id = NULL;
  foreach ($originals as $original) {
    if (!$original->get('field_article_image')->isEmpty()) {
      $image_id = $original->get('field_article_image')->target_id;
      break;
    }
  }
  if (!$image_id) {
    throw new RuntimeException('An imported article preview image is required for this test.');
  }
  $term = Term::create(['vid' => 'energy_categories', 'name' => $token]);
  $term->save();
  for ($i = 0; $i < 13; $i++) {
    $nodes[$i] = Node::create([
      'type' => 'article',
      'title' => "{$token}-{$i}",
      'status' => 1,
      'created' => time() + $i,
      'body' => ['value' => '<p>Obsah testovacího článku.</p>', 'summary' => 'Testovací souhrn.', 'format' => 'energy_html'],
      'field_categories' => [['target_id' => $term->id()], ['target_id' => $solar->id()]],
      'field_article_image' => ['target_id' => $image_id, 'alt' => "{$token}-image"],
    ]);
    $nodes[$i]->save();
  }

  $blog = $get('/blog');
  $check(str_contains($blog, "{$token}-12"), 'New article is missing from the blog.');
  $check(str_contains($blog, "alt=\"{$token}-image\""), 'Article preview image is missing.');
  $check(str_contains($blog, 'Testovací souhrn.'), 'Article summary is missing.');
  $check(!str_contains($blog, "{$token}-0"), 'First blog page exceeds the page size.');
  $check(str_contains($get('/blog?page=1'), "{$token}-0"), 'Second blog page is missing articles.');
  $check(str_contains($get('/category/fotovoltaika'), "{$token}-12"), 'Existing category did not update.');
  $check(str_contains($get('/taxonomy/term/' . $term->id()), "{$token}-12"), 'New category did not show its articles.');
  $check(str_contains($get('/taxonomy/term/' . $term->id() . '?page=1'), "{$token}-0"), 'New category pagination is missing articles.');
  $check(str_contains($get('/category/vse'), "{$token}-12"), 'The all-articles category did not update.');

  // Each edit represents a separate editor request, rather than one Drush request.
  \Drupal::service('cache_tags.invalidator')->resetChecksums();
  $nodes[12]->setTitle("{$token}-updated");
  $nodes[12]->set('field_categories', [['target_id' => $term->id()]]);
  $nodes[12]->save();
  $check(str_contains($get('/blog'), "{$token}-updated"), 'Edited title did not update in the blog.');
  $check(!str_contains($get('/category/fotovoltaika'), "{$token}-updated"), 'Article remained in the previous category.');
  \Drupal::service('cache_tags.invalidator')->resetChecksums();
  $nodes[12]->setUnpublished();
  $nodes[12]->save();
  $check(!str_contains($get('/blog'), "{$token}-updated"), 'Unpublished article is visible in the blog.');
  $check(!str_contains($get('/taxonomy/term/' . $term->id()), "{$token}-updated"), 'Unpublished article is visible in the category.');
  print "Article listing, pagination, categories, edits, and unpublishing passed.\n";
}
finally {
  \Drupal::service('cache_tags.invalidator')->resetChecksums();
  foreach ($nodes as $node) {
    if (!$node->isNew()) {
      $node->delete();
    }
  }
  if ($term && !$term->isNew()) {
    $term->delete();
  }
}
