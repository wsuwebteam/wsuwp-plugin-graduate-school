<?php namespace WSUWP\Plugin\Graduate;

class Single{
	
	public static function init() {

		add_filter( 'the_content', array( __CLASS__, 'display_fact_sheet' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_factsheet_styles' ) );

	}

	/**
	 * Load the public factsheet stylesheet on a single factsheet.
	 */
	public static function enqueue_factsheet_styles() {
		if ( ! is_singular( 'gs-factsheet' ) ) {
			return;
		}

		wp_enqueue_style(
			'gsdp-factsheet',
			Plugin::get( 'url' ) . '/css/factsheet.css',
			array(),
			WSUWPPLUGINGRADUATEVERSION
		);
	}


	public static function display_fact_sheet( $content ) {

        remove_filter( 'the_content', array( __CLASS__, 'display_fact_sheet' ), 20 );

        if ( is_main_query() && is_singular( 'gs-factsheet' ) ) {

            $factsheet_data = \WSUWP_Graduate_Degree_Programs::get_factsheet_data( get_the_id() );

            ob_start();

            include Plugin::get( 'dir' ) . '/templates/factsheet.php';

            $content = ob_get_clean();

        }
		
		return $content;


	}

}

Single::init();
