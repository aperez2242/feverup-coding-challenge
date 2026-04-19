<?php

/**
 * Integration test for the Pokémon importer.
 * Ensures that import_from_pokeapi() creates a valid Pokémon post with all expected meta.
 */

class Test_Importer extends WP_UnitTestCase
{
    private Pokemon_CPT $plugin;

    public function setUp(): void
    {
        parent::setUp();
        $this->plugin = new Pokemon_CPT();
    }

    public function test_import_creates_post(): void
    {
        add_filter( 'pre_http_request', function ( $preempt, $args, $url ) {
            // Pokémon endpoint
            if ( $url === 'https://pokeapi.co/api/v2/pokemon/testmon' ) {
                return [
                    'headers'  => [],
                    'body'     => json_encode( [
                        'id'      => 999,
                        'name'    => 'testmon',
                        'weight'  => 42,
                        'sprites' => [
                            'front_default' => 'https://example.com/img.png',
                            'other'         => [ 'official-artwork' => [ 'front_default' => 'https://example.com/img.png' ] ],
                        ],
                        'types'   => [
                            [ 'type' => [ 'name' => 'grass' ] ],
                            [ 'type' => [ 'name' => 'poison' ] ],
                        ],
                        'species' => [ 'url' => 'https://pokeapi.co/api/v2/pokemon-species/1/' ],
                        'moves'   => [
                            [ 'move' => [ 'name' => 'tackle',    'url' => 'https://pokeapi.co/api/v2/move/1/' ] ],
                            [ 'move' => [ 'name' => 'vine-whip', 'url' => 'https://pokeapi.co/api/v2/move/22/' ] ],
                        ],
                    ] ),
                    'response' => [ 'code' => 200, 'message' => 'OK' ],
                    'cookies'  => [],
                    'filename' => null,
                ];
            }

            // Species endpoint
            if ( $url === 'https://pokeapi.co/api/v2/pokemon-species/1/' ) {
                return [
                    'headers'  => [],
                    'body'     => json_encode( [
                        'flavor_text_entries' => [
                            [ 'flavor_text' => 'A strange seed was planted.', 'language' => [ 'name' => 'en' ] ],
                        ],
                        'pokedex_numbers'     => [
                            [ 'entry_number' => 1,  'pokedex' => [ 'name' => 'kanto' ] ],
                            [ 'entry_number' => 80, 'pokedex' => [ 'name' => 'paldea' ] ],
                        ],
                    ] ),
                    'response' => [ 'code' => 200, 'message' => 'OK' ],
                    'cookies'  => [],
                    'filename' => null,
                ];
            }

            // Move endpoints — matched by exact URL to avoid false positives
            $move_map = [
                'https://pokeapi.co/api/v2/move/1/'  => 'tackle',
                'https://pokeapi.co/api/v2/move/22/' => 'vine-whip',
            ];
            if ( isset( $move_map[ $url ] ) ) {
                return [
                    'headers'  => [],
                    'body'     => json_encode( [
                        'name'           => $move_map[ $url ],
                        'effect_entries' => [
                            [
                                'language'     => [ 'name' => 'en' ],
                                'short_effect' => 'Inflicts regular damage with no additional effect.',
                            ],
                        ],
                    ] ),
                    'response' => [ 'code' => 200, 'message' => 'OK' ],
                    'cookies'  => [],
                    'filename' => null,
                ];
            }

            // Image sideload — return a WP_Error so attach_image() exits cleanly
            // without making a real HTTP request during tests.
            if ( strpos( $url, 'https://example.com/' ) === 0 ) {
                return new \WP_Error( 'mock', 'Mocked image download' );
            }

            return $preempt;
        }, 10, 3 );

        $post_id = $this->plugin->import_from_pokeapi( 'testmon' );

        $this->assertIsInt( $post_id, 'Import should return a valid integer post ID.' );
        $this->assertGreaterThan( 0, $post_id );
        $this->assertEquals( 'Testmon', get_post( $post_id )->post_title );
        $this->assertEquals( 42, (int) get_post_meta( $post_id, 'pokemon_weight', true ) );

        $term_names = wp_get_post_terms( $post_id, 'pokemon_type', [ 'fields' => 'names' ] );
        $this->assertContains( 'grass', $term_names );
        $this->assertContains( 'poison', $term_names );

        // Old dex = kanto (first in our order), new dex = paldea (last)
        $this->assertEquals( 1,       (int) get_post_meta( $post_id, 'pokedex_old_number', true ) );
        $this->assertEquals( 'kanto', get_post_meta( $post_id, 'pokedex_old_version', true ) );
        $this->assertEquals( 80,      (int) get_post_meta( $post_id, 'pokedex_new_number', true ) );
        $this->assertEquals( 'paldea', get_post_meta( $post_id, 'pokedex_new_version', true ) );

        $moves = get_post_meta( $post_id, 'pokemon_moves', true );
        $this->assertIsArray( $moves );
        $this->assertCount( 2, $moves, 'Importer should store two moves.' );
        $this->assertEquals( 'tackle', $moves[0]['name'] );
        $this->assertEquals( 'Inflicts regular damage with no additional effect.', $moves[0]['short_effect'] );
    }

    public function test_import_throws_on_invalid_name(): void
    {
        add_filter( 'pre_http_request', function ( $preempt, $args, $url ) {
            if ( strpos( $url, 'https://pokeapi.co/api/v2/pokemon/' ) === 0 ) {
                return [
                    'headers'  => [],
                    'body'     => '{"detail": "Not Found"}',
                    'response' => [ 'code' => 404, 'message' => 'Not Found' ],
                    'cookies'  => [],
                    'filename' => null,
                ];
            }
            return $preempt;
        }, 10, 3 );

        $this->expectException( \RuntimeException::class );
        $this->plugin->import_from_pokeapi( 'definitelynotapokemon' );
    }
}