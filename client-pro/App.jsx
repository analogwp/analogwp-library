/**
 * Main App Component
 *
 * Handles hash-based routing for the admin pages.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { useState, useEffect } from '@wordpress/element';
import { SlotFillProvider } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

// Pages
import Reports from './pages/Reports';
import Dashboard from './pages/Dashboard';
import Connections from './pages/Connections';

// Components
import Header from './components/Header';

/**
 * Route configuration
 */
const routes = {
	'': Dashboard,
	'#dashboard': Dashboard,
	'#reports': Reports,
	'#connections': Connections,
};

/**
 * Get current hash from URL, falling back to initialRoute from PHP
 *
 * @return {string} Current hash or initialRoute or empty string.
 */
const getCurrentHash = () => {
	const hash = window.location.hash || '';

	// If no hash but we have an initialRoute from PHP, use that
	if ( ! hash && window.agwpProAdmin?.initialRoute ) {
		const initialRoute = '#' + window.agwpProAdmin.initialRoute;
		// Update the URL hash without triggering navigation
		window.history.replaceState( null, '', initialRoute );
		return initialRoute;
	}

	return hash;
};

/**
 * Main App component with hash-based routing.
 *
 * @return {JSX.Element} App component.
 */
const App = () => {
	const [ currentRoute, setCurrentRoute ] = useState( getCurrentHash() );

	useEffect( () => {
		const handleHashChange = () => {
			setCurrentRoute( getCurrentHash() );
		};

		window.addEventListener( 'hashchange', handleHashChange );

		return () => {
			window.removeEventListener( 'hashchange', handleHashChange );
		};
	}, [] );

	// Get the component for the current route, fallback to Dashboard.
	const PageComponent = routes[ currentRoute ] || Dashboard;

	return (
		<SlotFillProvider>
			<div className="agwp-pro-admin agwp-pro-admin--header-nav">
				<Header currentRoute={ currentRoute } />
				<main className="agwp-pro-admin__content">
					<PageComponent />
				</main>
			</div>
		</SlotFillProvider>
	);
};

export default App;
