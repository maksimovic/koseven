<?php
/**
 * Tests the user guide's additions to Markdown
 *
 * @package    Kohana/Userguide
 * @group      kohana
 * @group      kohana.userguide
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Userguide_MarkdownTest extends Unittest_TestCase
{
	/**
	 * @test
	 */
	public function test_underlined_headers_get_ids()
	{
		$html = Kodoc_Markdown::markdown("Main Title\n==========\n\nSub Title\n---------\n\nChosen Id {#chosen}\n---------\n");

		$this->assertStringContainsString('<h1 id="main-title">Main Title</h1>', $html);
		$this->assertStringContainsString('<h2 id="sub-title">Sub Title</h2>', $html);
		$this->assertStringContainsString('<h2 id="chosen">Chosen Id</h2>', $html);
	}

	/**
	 * @test
	 */
	public function test_views_are_included()
	{
		$html = Kodoc_Markdown::markdown("{{userguide/examples/hello_world_error}}\n\n{{unittest/no/such/view}}");

		$this->assertStringContainsString('#kohana_error { background: #ddd;', $html);
		$this->assertStringContainsString('{{unittest/no/such/view}}', $html);
	}

	/**
	 * @test
	 */
	public function test_views_that_fail_show_the_error()
	{
		$html = Kodoc_Markdown::markdown('{{userguide/examples/error}}');

		$this->assertStringContainsString('ErrorException', $html);
		$this->assertStringContainsString('var_does_not_exist', $html);
	}

	/**
	 * @test
	 */
	public function test_repeated_headings_get_numbered_ids()
	{
		$html = Kodoc_Markdown::markdown("# Same\n\n# Same\n\nSame\n====\n");

		$this->assertStringContainsString('<h1 id="same">', $html);
		$this->assertStringContainsString('<h1 id="same-1">', $html);
		$this->assertStringContainsString('<h1 id="same-2">', $html);
		$this->assertStringContainsString('<h1 id="same">', Kodoc_Markdown::markdown('# Same'));
	}

	/**
	 * @test
	 */
	public function test_dashes_under_a_list_item_do_not_make_a_heading()
	{
		$this->assertStringNotContainsString('<h2', Kodoc_Markdown::markdown("- item\n-\n"));
	}

	/**
	 * @test
	 */
	public function test_code_blocks_are_coloured()
	{
		$html = Kodoc_Markdown::markdown("Indented:\n\n    \$a = 1;\n\nBetween tildes:\n\n~~~\n\necho 'b';\n\n~~~\n");

		$this->assertStringContainsString("<pre><code><span class=\"php-html\"><span class=\"php-default\">\$a </span><span class=\"php-keyword\">= </span><span class=\"php-default\">1</span><span class=\"php-keyword\">;</span></span>\n</code></pre>", $html);
		$this->assertStringContainsString("<pre><code><span class=\"php-html\"><span class=\"php-keyword\">echo </span><span class=\"php-string\">'b'</span><span class=\"php-keyword\">;</span></span>\n</code></pre>", $html);
	}

	/**
	 * @test
	 */
	public function test_code_between_tildes_loses_the_indentation_every_line_shares()
	{
		$html = Kodoc_Markdown::markdown("~~~\n\tif (\$a)\n\t{\n\n\t\techo 1;\n\t}\n~~~\n");

		$this->assertStringContainsString("<span class=\"php-keyword\">if (</span><span class=\"php-default\">\$a</span><span class=\"php-keyword\">)\n{\n\n    echo </span>", $html);
	}
}
