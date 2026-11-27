import re
import sys
import unittest
from pathlib import Path
from unittest.mock import patch
from xml.etree import ElementTree as ET

sys.path.insert(0, str(Path(__file__).resolve().parent))

from import_public_content import (
    ALLOWED_CLASSES,
    PageSanitizer,
    SITEMAP_URL,
    TreeParser,
    classify_content_type,
    extract_background_rules,
    internal_url,
    load_sitemap,
    parse_page,
    sanitize_svg,
)


class PublicContentSanitizerTests(unittest.TestCase):
    def render(self, source, url="https://www.restylenergy.cz/", background_assets=None):
        parser = TreeParser()
        parser.feed(source)
        sanitizer = PageSanitizer(url, Path("content/assets"), {}, [], background_assets)
        form_url = "/kontakt/#form"
        return sanitizer.render(parser.root, form_url)

    def test_removes_active_content_and_form_controls_but_keeps_form_link(self):
        rendered = self.render(
            '<p onclick="alert(1)">A</p><script>bad()</script>'
            '<form class="wpcf7-form cf7-style" action="https://production.example/submit"><input name="email"></form>'
        )
        self.assertIn("<p>A</p>", rendered)
        self.assertNotIn("alert", rendered)
        self.assertNotIn("bad()", rendered)
        self.assertNotIn("<form", rendered)
        self.assertNotIn("<input", rendered)
        self.assertIn('href="/kontakt/#form"', rendered)

    def test_localizes_internal_links_and_rejects_javascript_urls(self):
        rendered = self.render(
            '<a href="https://www.restylenergy.cz/fotovoltaika/">Detail</a>'
            '<a href="javascript:alert(1)">unsafe</a>'
        )
        self.assertIn('href="/fotovoltaika/"', rendered)
        self.assertNotIn("javascript:", rendered)
        self.assertNotIn("alert(1)", rendered)

    def test_contact_form_uses_contact_page_anchor_without_submitting(self):
        rendered = self.render(
            '<form class="wpcf7-form cf7-style"></form>',
            "https://www.restylenergy.cz/kontakt/",
        )
        self.assertIn('href="/kontakt/#form"', rendered)
        self.assertIn("Pokračovat na formulář", rendered)

    def test_search_form_is_skipped_not_replaced_with_contact_link(self):
        parser = TreeParser()
        parser.feed(
            '<p>Text před hledáním</p><form role="search" method="get" '
            'id="searchform" action="https://www.restylenergy.cz/"><input name="s"></form>'
            '<p>Text za hledáním</p>'
        )
        warnings = []
        sanitizer = PageSanitizer("https://www.restylenergy.cz/fotovoltaika/", Path("content/assets"), {}, warnings)
        rendered = sanitizer.render(parser.root, "/kontakt/#form")
        self.assertIn("Text před hledáním", rendered)
        self.assertIn("Text za hledáním", rendered)
        self.assertNotIn("<form", rendered)
        self.assertNotIn("<input", rendered)
        self.assertNotIn("/kontakt/", rendered)
        self.assertEqual(warnings, ["Skipped search form on https://www.restylenergy.cz/fotovoltaika/"])

    def test_unrecognized_form_is_skipped_and_reported(self):
        parser = TreeParser()
        parser.feed('<form action="/submit"><input name="email" value="sensitive"></form>')
        warnings = []
        sanitizer = PageSanitizer("https://www.restylenergy.cz/studie/", Path("content/assets"), {}, warnings)
        rendered = sanitizer.render(parser.root, "/kontakt/#form")
        self.assertEqual(rendered, "")
        self.assertEqual(warnings, ["Skipped unrecognized form on https://www.restylenergy.cz/studie/"])
        self.assertNotIn("sensitive", str(warnings))

    def test_search_marker_overrides_contact_class(self):
        rendered = self.render('<form role="search" class="wpcf7-form"><input name="s"></form>')
        self.assertNotIn("/kontakt/", rendered)

    def test_gallery_lazy_image_uses_localized_source(self):
        parser = TreeParser()
        parser.feed('<img data-src-fg="https://media.smtx.cz/photo.jpg" src="data:image/svg+xml,placeholder" alt="Fotografie">')
        sanitizer = PageSanitizer("https://www.restylenergy.cz/studie/", Path("content/assets"), {}, [])
        with patch.object(sanitizer, "download_asset", return_value="energy-asset:photo.jpg") as download:
            rendered = sanitizer.render(parser.root, "/kontakt/#form")
        download.assert_called_once_with("https://media.smtx.cz/photo.jpg", "image")
        self.assertIn('<img src="energy-asset:photo.jpg" alt="Fotografie">', rendered)
        self.assertNotIn("data:", rendered)

    def test_home_slider_contact_is_a_working_link(self):
        source = '<div class="tp-caption rev-btn" data-actions="ignored">KONTAKT </div>'
        rendered = self.render(source, "https://www.restylenergy.cz/")
        self.assertIn('<a class="tp-caption rev-btn" href="/kontakt/">KONTAKT</a>', rendered)
        self.assertNotIn("data-actions", rendered)
        self.assertNotIn('href="/kontakt/"', self.render(source, "https://www.restylenergy.cz/studie/"))

    def test_counter_uses_safe_numeric_target(self):
        rendered = self.render(
            '<span class="counter-number" data-to="2598">0</span>'
            '<span class="counter-number" data-to="unsafe">0</span>'
        )
        self.assertIn("<span>2598</span>", rendered)
        self.assertIn("<span>0</span>", rendered)
        self.assertNotIn("data-to", rendered)

    def test_only_exact_contact_form_class_is_recognized(self):
        rendered = self.render('<form class="wpcf7-form-fake"></form><form class="wpcf7-form"></form>')
        self.assertEqual(rendered.count('href="/kontakt/#form"'), 1)

    def test_internal_absolute_url_becomes_local_path(self):
        self.assertEqual(
            internal_url("https://www.restylenergy.cz/kontakt/?from=home#map", "https://www.restylenergy.cz/"),
            "/kontakt/?from=home#map",
        )

    def test_contact_links_are_preserved(self):
        self.assertEqual(
            internal_url("mailto:info@example.cz?subject=Dotaz", "https://www.restylenergy.cz/"),
            "mailto:info@example.cz?subject=Dotaz",
        )
        self.assertEqual(
            internal_url("tel:+420123456789", "https://www.restylenergy.cz/"),
            "tel:+420123456789",
        )

    def test_preserves_only_structural_class_allowlist(self):
        rendered = self.render(
            '<div class="vc_row vc_row-fluid unknown" onclick="alert(1)" style="display:none">'
            '<div class="wpb_column vc_col-md-6 vc_col-md-600">'
            '<div class="rev_slider_wrapper wpb_wrapper" id="danger">Text</div></div></div>'
        )
        self.assertIn('<div class="vc_row vc_row-fluid">', rendered)
        self.assertIn('<div class="wpb_column vc_col-md-6">', rendered)
        self.assertIn('<div class="rev_slider_wrapper wpb_wrapper">', rendered)
        for forbidden in ("unknown", "onclick", "style=", "vc_col-md-600", 'id='):
            self.assertNotIn(forbidden, rendered)

    def test_jumbotron_class_is_preserved_only_on_divs(self):
        rendered = self.render('<div class="jumbotron"><p class="jumbotron">Text</p></div>')
        self.assertEqual(rendered, '<div class="jumbotron"><p>Text</p></div>')

    def test_sidebar_wrapper_is_retained_without_unsafe_attributes(self):
        rendered = self.render(
            '<div class="row"><div class="col-md-9">Content</div>'
            '<aside class="sidebar sidebar-right col-md-3" onclick="bad()">'
            '<div>Menu</div><div>Contact</div></aside></div>'
        )
        self.assertIn('<div class="col-md-3"><div>Menu</div><div>Contact</div></div>', rendered)
        self.assertNotIn("onclick", rendered)
        self.assertNotIn("sidebar-right", rendered)

    def test_injected_class_values_and_unsafe_attributes_are_removed(self):
        rendered = self.render(
            '<div class="vc_row&quot; onmouseover=&quot;bad() vc_col-md-12" '
            'data-evil="x" style="background:url(javascript:x)">safe</div>'
        )
        self.assertNotIn("onmouseover", rendered)
        self.assertNotIn("javascript", rendered)
        self.assertNotIn("data-evil", rendered)
        self.assertNotIn("style", rendered)
        self.assertIn("vc_col-md-12", rendered)

    def test_preserves_betheme_layout_structure_as_safe_theme_classes(self):
        rendered = self.render(
            '<div class="mcb-section mcb-section-inner">'
            '<div class="mcb-wrap"><div class="mcb-column mcb-column-inner">Content</div></div></div>'
        )
        self.assertIn('<div class="vc_row vc_row-fluid">', rendered)
        self.assertIn('<div class="wpb_row">', rendered)
        self.assertIn('<div class="wpb_column vc_column-inner">Content</div>', rendered)

    def test_preserves_source_headline_and_maps_sections_to_safe_layout_markup(self):
        rendered = self.render('<section class="mcb-section"><h1>Hero</h1></section>')
        self.assertEqual(rendered, '<div class="vc_row"><h1>Hero</h1></div>')

    def test_localizes_safe_betheme_background_images(self):
        backgrounds = extract_background_rules(
            'section.mcb-section-hero{background-image:url("https://www.restylenergy.cz/hero.jpg#1");}'
            '.mcb-item-card{background:url(/card.jpg) center/cover;}'
        )
        self.assertEqual(
            backgrounds,
            {
                "mcb-section-hero": "https://www.restylenergy.cz/hero.jpg#1",
                "mcb-item-card": "/card.jpg",
            },
        )
        rendered = self.render(
            '<section class="mcb-section mcb-section-hero">Hero</section>',
            background_assets={"mcb-section-hero": "energy-asset:hero.jpg"},
        )
        self.assertEqual(
            rendered,
            '<div class="vc_row"><img class="rev-slidebg" src="energy-asset:hero.jpg" alt="">Hero</div>',
        )

    def test_uses_background_assets_added_after_sanitizer_creation(self):
        backgrounds = {}
        parser = TreeParser()
        parser.feed('<section class="mcb-section-hero">Hero</section>')
        sanitizer = PageSanitizer(
            "https://www.restylenergy.cz/",
            Path("content/assets"),
            {},
            [],
            backgrounds,
        )
        backgrounds["mcb-section-hero"] = "energy-asset:hero.jpg"

        self.assertIn(
            '<img class="rev-slidebg" src="energy-asset:hero.jpg" alt="">',
            sanitizer.render(parser.root, "/kontakt/#form"),
        )

    def test_classifies_posts_and_archive_routes(self):
        self.assertEqual(classify_content_type("/sluzba/", "page"), "page")
        self.assertEqual(classify_content_type("/clanek/", "article"), "article")
        self.assertEqual(classify_content_type("/blog/", "article"), "archive")
        self.assertEqual(classify_content_type("/category/solar/", "archive"), "archive")

    def test_prefers_real_lazy_image_url_over_inline_placeholder(self):
        parser = TreeParser()
        parser.feed(
            '<img src="data:image/svg+xml;base64,PHN2Zz4=" '
            'data-src="https://media.smtx.cz/logo.svg" alt="Logo">'
        )
        sanitizer = PageSanitizer("https://www.restylenergy.cz/", Path("content/assets"), {}, [])
        with patch.object(sanitizer, "download_asset", return_value="energy-asset:logo.svg") as download:
            rendered = sanitizer.render(parser.root, "/kontakt/#form")
        self.assertIn('src="energy-asset:logo.svg"', rendered)
        self.assertEqual(download.call_args.args[0], "https://media.smtx.cz/logo.svg")

    def test_svg_sanitizer_removes_active_and_external_content(self):
        source = b"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10">
          <script>alert(1)</script><path d="M0 0h10v10z" fill="#fff" onload="bad()"/>
          <image href="https://example.test/track.svg"/>
        </svg>"""
        sanitized = sanitize_svg(source)
        root = ET.fromstring(sanitized)
        self.assertEqual(root.tag.rsplit("}", 1)[-1], "svg")
        self.assertNotIn(b"script", sanitized)
        self.assertNotIn(b"onload", sanitized)
        self.assertNotIn(b"example.test", sanitized)
        self.assertIn(b'M0 0h10v10z', sanitized)

    def test_svg_sanitizer_strips_external_doctype_without_loading_it(self):
        source = (
            b'<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" '
            b'"http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">'
            b'<svg xmlns="http://www.w3.org/2000/svg"><path d="M0 0"/></svg>'
        )
        sanitized = sanitize_svg(source)
        self.assertNotIn(b"DOCTYPE", sanitized)
        self.assertIn(b'<path d="M0 0"', sanitized)

    def test_svg_sanitizer_rejects_document_type_declarations(self):
        with self.assertRaises(ValueError):
            sanitize_svg(
                b'<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>'
                b'<svg xmlns="http://www.w3.org/2000/svg">&xxe;</svg>'
            )

    def test_drupal_allowlist_matches_sanitizer(self):
        config = Path(__file__).parent / "format/filter.format.energy_html.yml"
        tags = re.findall(r"<([a-z0-9]+)([^>]*)>", config.read_text())
        self.assertGreater(len(tags), 20)
        for tag, attrs in tags:
            if tag == "h1":
                self.assertEqual(attrs.strip(), "")
                continue
            if tag != "tfoot":
                match = re.search(r'class="([^"]+)"', attrs)
                self.assertIsNotNone(match, tag)
                expected_classes = ALLOWED_CLASSES if tag == "div" else ALLOWED_CLASSES - {"jumbotron"}
                self.assertEqual(set(match.group(1).split()), expected_classes, tag)

    def test_loads_child_sitemaps_from_public_sitemap_index(self):
        index = b"""<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
          <sitemap><loc>https://www.restylenergy.cz/page-sitemap.xml</loc></sitemap>
          <sitemap><loc>https://www.restylenergy.cz/post-sitemap.xml</loc></sitemap>
        </sitemapindex>"""
        pages = b"""<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
          <url><loc>https://www.restylenergy.cz/kontakt/</loc><lastmod>2026-10-09</lastmod></url>
        </urlset>"""
        posts = b"""<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
          <url><loc>https://www.restylenergy.cz/blog/</loc></url>
        </urlset>"""
        responses = {
            SITEMAP_URL: index,
            "https://www.restylenergy.cz/page-sitemap.xml": pages,
            "https://www.restylenergy.cz/post-sitemap.xml": posts,
        }
        with patch(
            "import_public_content.fetch",
            side_effect=lambda url, limit: (responses[url], "application/xml", url),
        ):
            self.assertEqual(
                load_sitemap(),
                [
                    ("https://www.restylenergy.cz/kontakt/", "2026-10-09", "page"),
                    ("https://www.restylenergy.cz/blog/", "", "article"),
                ],
            )

    def test_discovers_category_archives_from_rendered_content(self):
        source = b"""<html><head><title>Domov</title></head><body>
          <main class="sections_group"><div class="entry-content">
          <a href="/category/fotovoltaika/">Fotovoltaika</a>
          <a href="https://www.restylenergy.cz/category/studie">Studie</a>
          </div></main></body></html>"""
        with patch(
            "import_public_content.fetch",
            return_value=(source, "text/html", "https://www.restylenergy.cz/"),
        ):
            page, warnings, categories = parse_page(
                "https://www.restylenergy.cz/", "", {}, Path("content/assets")
            )
        self.assertEqual(page["path"], "/")
        self.assertEqual(categories, {"/category/fotovoltaika/", "/category/studie/"})
        self.assertEqual(warnings, [])


if __name__ == "__main__":
    unittest.main()
