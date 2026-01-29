<?php

namespace Tests\Unit;

use App\Services\AIParserService;
use Tests\TestCase;

class AIParserServiceTest extends TestCase
{
    private AIParserService $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new AIParserService();
    }

    public function test_parses_registration_intent(): void
    {
        $result = $this->parser->parse('START SMARTDUKA Mama Jane Kiosk');

        $this->assertEquals('register_shop', $result['intent']);
        $this->assertEquals('Mama Jane Kiosk', $result['entities']['shop_name']);
        $this->assertGreaterThanOrEqual(0.9, $result['confidence']);
    }

    public function test_parses_simple_registration(): void
    {
        $result = $this->parser->parse('register');

        $this->assertEquals('register_shop', $result['intent']);
    }

    public function test_parses_sale_intent(): void
    {
        $result = $this->parser->parse('Sold 3 packets of milk');

        $this->assertEquals('record_sale', $result['intent']);
        $this->assertEquals(3, $result['entities']['quantity']);
        $this->assertEquals('Milk', $result['entities']['product']);
    }

    public function test_parses_alternative_sale_format(): void
    {
        $result = $this->parser->parse('5 bread sold');

        $this->assertEquals('record_sale', $result['intent']);
        $this->assertEquals(5, $result['entities']['quantity']);
        $this->assertEquals('Bread', $result['entities']['product']);
    }

    public function test_parses_restock_intent(): void
    {
        $result = $this->parser->parse('Add 50 loaves of bread');

        $this->assertEquals('restock', $result['intent']);
        $this->assertEquals(50, $result['entities']['quantity']);
        $this->assertEquals('Bread', $result['entities']['product']);
    }

    public function test_parses_received_as_restock(): void
    {
        $result = $this->parser->parse('received 20 sodas');

        $this->assertEquals('restock', $result['intent']);
        $this->assertEquals(20, $result['entities']['quantity']);
    }

    public function test_parses_stock_check_intent(): void
    {
        $result = $this->parser->parse('Stock');

        $this->assertEquals('check_stock', $result['intent']);
    }

    public function test_parses_specific_stock_check(): void
    {
        $result = $this->parser->parse('stock of milk');

        $this->assertEquals('check_stock', $result['intent']);
        $this->assertEquals('Milk', $result['entities']['product']);
    }

    public function test_parses_insights_intent(): void
    {
        $result = $this->parser->parse('What sold most today?');

        $this->assertEquals('get_insights', $result['intent']);
    }

    public function test_parses_help_intent(): void
    {
        $result = $this->parser->parse('help');

        $this->assertEquals('help', $result['intent']);
        $this->assertEquals(1.0, $result['confidence']);
    }

    public function test_returns_unknown_for_gibberish(): void
    {
        $result = $this->parser->parse('asdfghjkl');

        $this->assertEquals('unknown', $result['intent']);
        $this->assertEquals(0.0, $result['confidence']);
    }

    public function test_normalizes_product_names(): void
    {
        $result = $this->parser->parse('sold 2 BOTTLES OF SODA');

        $this->assertEquals('Soda', $result['entities']['product']);
    }
}
