<?php

use Drupal\block\Entity\Block;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\editor\Entity\Editor;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\filter\Entity\FilterFormat;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;
use Symfony\Component\Yaml\Yaml;

if (!class_exists('\Drupal')) {
  throw new RuntimeException('Run this script through Drush after Drupal has bootstrapped.');
}

$project_root = dirname(__DIR__);
$vocabulary_id = 'energy_categories';
$types = [
  'page' => ['name' => 'Stránka', 'description' => 'Veřejná informační stránka.'],
  'article' => ['name' => 'Článek', 'description' => 'Článek z oboru.'],
  'archive' => ['name' => 'Archiv', 'description' => 'Archiv článků nebo kategorie.'],
];

foreach ([
  'restylenergy_account_menu',
  'restylenergy_breadcrumbs',
  'restylenergy_help',
  'restylenergy_main_menu',
  'restylenergy_page_title',
  'restylenergy_powered',
  'restylenergy_site_branding',
] as $block_id) {
  $block = Block::load($block_id);
  if ($block && $block->getTheme() === 'restylenergy') {
    $block->delete();
  }
}

if (!Vocabulary::load($vocabulary_id)) {
  Vocabulary::create([
    'vid' => $vocabulary_id,
    'name' => 'Kategorie článků',
    'description' => 'Tématické kategorie článků Restyl Energy.',
  ])->save();
}

if (!FieldStorageConfig::loadByName('node', 'body')) {
  FieldStorageConfig::create([
    'field_name' => 'body',
    'entity_type' => 'node',
    'type' => 'text_with_summary',
    'settings' => ['max_length' => 0],
    'cardinality' => 1,
  ])->save();
}

if (!FieldStorageConfig::loadByName('node', 'field_categories')) {
  FieldStorageConfig::create([
    'field_name' => 'field_categories',
    'entity_type' => 'node',
    'type' => 'entity_reference',
    'settings' => ['target_type' => 'taxonomy_term'],
    'cardinality' => -1,
  ])->save();
}

if (!FieldStorageConfig::loadByName('node', 'field_article_image')) {
  FieldStorageConfig::create([
    'field_name' => 'field_article_image',
    'entity_type' => 'node',
    'type' => 'image',
    'settings' => ['uri_scheme' => 'public'],
    'cardinality' => 1,
  ])->save();
}

foreach ($types as $machine_name => $definition) {
  if (!NodeType::load($machine_name)) {
    NodeType::create([
      'type' => $machine_name,
      'name' => $definition['name'],
      'description' => $definition['description'],
      'new_revision' => TRUE,
      'preview_mode' => 1,
      'display_submitted' => $machine_name === 'article',
    ])->save();
  }

  if (!FieldConfig::loadByName('node', $machine_name, 'body')) {
    FieldConfig::create([
      'field_name' => 'body',
      'entity_type' => 'node',
      'bundle' => $machine_name,
      'label' => 'Obsah',
      'required' => FALSE,
      'settings' => [
        'display_summary' => $machine_name === 'article',
        'text_processing' => TRUE,
      ],
    ])->save();
  }

  if ($machine_name === 'article') {
    if (!FieldConfig::loadByName('node', 'article', 'field_article_image')) {
      FieldConfig::create([
        'field_name' => 'field_article_image',
        'entity_type' => 'node',
        'bundle' => 'article',
        'label' => 'Náhledový obrázek',
        'description' => 'Obrázek zobrazený ve výpisu článků.',
        'settings' => [
          'file_extensions' => 'png jpg jpeg webp gif',
          'file_directory' => 'articles',
          'alt_field' => TRUE,
          'alt_field_required' => TRUE,
        ],
      ])->save();
    }

    $body_field = FieldConfig::loadByName('node', 'article', 'body');
    $body_field->setSetting('display_summary', TRUE);
    $body_field->save();
  }

  if (in_array($machine_name, ['article', 'archive'], TRUE) && !FieldConfig::loadByName('node', $machine_name, 'field_categories')) {
    FieldConfig::create([
      'field_name' => 'field_categories',
      'entity_type' => 'node',
      'bundle' => $machine_name,
      'label' => 'Kategorie',
      'required' => FALSE,
      'settings' => [
        'handler' => 'default:taxonomy_term',
        'handler_settings' => [
          'target_bundles' => [$vocabulary_id => $vocabulary_id],
          'sort' => ['field' => 'name', 'direction' => 'asc'],
          'auto_create' => FALSE,
        ],
      ],
    ])->save();
  }

  $view_display = EntityViewDisplay::load("node.{$machine_name}.default");
  if (!$view_display) {
    $view_display = EntityViewDisplay::create([
      'targetEntityType' => 'node',
      'bundle' => $machine_name,
      'mode' => 'default',
      'status' => TRUE,
    ]);
  }
  $view_display->setComponent('body', [
    'type' => 'text_default',
    'label' => 'hidden',
    'settings' => [],
    'weight' => 0,
  ]);
  if (in_array($machine_name, ['article', 'archive'], TRUE)) {
    $view_display->setComponent('field_categories', [
      'type' => 'entity_reference_label',
      'label' => 'hidden',
      'settings' => ['link' => TRUE],
      'weight' => 5,
    ]);
  }
  $view_display->save();

  $form_display = EntityFormDisplay::load("node.{$machine_name}.default");
  if (!$form_display) {
    $form_display = EntityFormDisplay::create([
      'targetEntityType' => 'node',
      'bundle' => $machine_name,
      'mode' => 'default',
      'status' => TRUE,
    ]);
  }
  $form_display->setComponent('body', [
    'type' => 'text_textarea_with_summary',
    'weight' => 0,
    'settings' => ['rows' => 20, 'summary_rows' => 3],
  ]);
  if (in_array($machine_name, ['article', 'archive'], TRUE)) {
    $form_display->setComponent('field_categories', [
      'type' => 'entity_reference_autocomplete',
      'weight' => 1,
      'settings' => [
        'match_operator' => 'CONTAINS',
        'match_limit' => 10,
        'size' => 60,
        'placeholder' => '',
      ],
    ]);
  }
  if ($machine_name === 'article') {
    $form_display->setComponent('field_article_image', [
      'type' => 'image_image',
      'weight' => 2,
      'settings' => ['preview_image_style' => 'thumbnail', 'progress_indicator' => 'throbber'],
    ]);
  }
  $form_display->save();
}

$format_path = $project_root . '/scripts/format/filter.format.energy_html.yml';
$editor_path = $project_root . '/scripts/format/editor.editor.energy_html.yml';
if (!is_readable($format_path) || !is_readable($editor_path)) {
  throw new RuntimeException('The safe Energy editor configuration files are missing.');
}

$format_data = Yaml::parseFile($format_path);
$format = FilterFormat::load('energy_html');
if (!$format) {
  $format = FilterFormat::create($format_data);
  $format->save();
}
else {
  $format_config = \Drupal::configFactory()->getEditable('filter.format.energy_html');
  $allowed_html = $format_data['filters']['filter_html']['settings']['allowed_html'];
  if ($format_config->get('filters.filter_html.settings.allowed_html') !== $allowed_html) {
    $format_config->set('filters.filter_html.settings.allowed_html', $allowed_html)->save();
    $format = FilterFormat::load('energy_html');
  }
}

$editor_data = Yaml::parseFile($editor_path);
$editor = Editor::load('energy_html');
if (!$editor) {
  Editor::create($editor_data)->save();
}
elseif ($editor->getFilterFormat()->id() !== 'energy_html') {
  throw new RuntimeException('The existing Energy editor is associated with a different text format.');
}
else {
  $editor_config = \Drupal::configFactory()->getEditable('editor.editor.energy_html');
  if ($editor_config->get('settings') !== $editor_data['settings']) {
    $editor_config->set('settings', $editor_data['settings'])->save();
  }
}

\Drupal::configFactory()->getEditable('system.site')
  ->set('default_langcode', 'cs')
  ->save();
\Drupal::configFactory()->getEditable('language.negotiation')
  ->set('url.prefixes.cs', '')
  ->save();

\Drupal::service('cache.render')->invalidateAll();
\Drupal::service('router.builder')->rebuild();
print "Restyl Energy content types, category vocabulary, editor format, and Czech URLs are configured.\n";
