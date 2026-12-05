/**
 * Custom Library Pro Admin App
 *
 * Main entry point for the React admin application.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { createRoot } from '@wordpress/element';
import App from './App';
import './styles/main.scss';

// Initialize the app when DOM is ready.
document.addEventListener( 'DOMContentLoaded', () => {
	const container = document.getElementById( 'agwp-pro-admin-app' );

	if ( container ) {
		const root = createRoot( container );
		root.render( <App /> );
	}
} );
