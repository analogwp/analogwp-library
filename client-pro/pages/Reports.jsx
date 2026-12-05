/**
 * Reports Page Component
 *
 * Displays template import analytics and statistics.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Spinner, SelectControl, Button } from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';

// Components
import StatsCards from '../components/reports/StatsCards';
import ImportsTable from '../components/reports/ImportsTable';
import TopTemplates from '../components/reports/TopTemplates';

/**
 * Reports page component.
 *
 * @return {JSX.Element} Reports component.
 */
const Reports = () => {
	const [ isLoading, setIsLoading ] = useState( true );
	const [ stats, setStats ] = useState( null );
	const [ imports, setImports ] = useState( [] );
	const [ topTemplates, setTopTemplates ] = useState( [] );
	const [ dateRange, setDateRange ] = useState( '30' );
	const [ pagination, setPagination ] = useState( {
		page: 1,
		perPage: 20,
		total: 0,
		totalPages: 0,
	} );

	/**
	 * Fetch analytics data from REST API.
	 */
	const fetchData = async () => {
		setIsLoading( true );

		try {
			const [ statsData, importsData, topData ] = await Promise.all( [
				apiFetch( {
					path: `/agwp-library-pro/v1/analytics/stats?days=${ dateRange }`,
				} ),
				apiFetch( {
					path: `/agwp-library-pro/v1/analytics/imports?days=${ dateRange }&page=${ pagination.page }&per_page=${ pagination.perPage }`,
				} ),
				apiFetch( {
					path: `/agwp-library-pro/v1/analytics/top-templates?days=${ dateRange }&limit=10`,
				} ),
			] );

			setStats( statsData );
			setImports( importsData.items || [] );
			setPagination( {
				...pagination,
				total: importsData.total || 0,
				totalPages: importsData.total_pages || 0,
			} );
			setTopTemplates( topData.items || [] );
		} catch ( error ) {
			console.error( 'Failed to fetch analytics:', error );
		} finally {
			setIsLoading( false );
		}
	};

	useEffect( () => {
		fetchData();
	}, [ dateRange, pagination.page, pagination.perPage ] );

	/**
	 * Handle date range change.
	 *
	 * @param {string} value New date range value.
	 */
	const handleDateRangeChange = ( value ) => {
		setDateRange( value );
		setPagination( { ...pagination, page: 1 } );
	};

	/**
	 * Handle page change.
	 *
	 * @param {number} newPage New page number.
	 */
	const handlePageChange = ( newPage ) => {
		setPagination( { ...pagination, page: newPage } );
	};

	/**
	 * Handle per page change.
	 *
	 * @param {number} newPerPage New per page value.
	 */
	const handlePerPageChange = ( newPerPage ) => {
		setPagination( { ...pagination, page: 1, perPage: newPerPage } );
	};

	/**
	 * Export data to CSV.
	 */
	const handleExport = async () => {
		try {
			const response = await apiFetch( {
				path: `/agwp-library-pro/v1/analytics/export?days=${ dateRange }`,
				parse: false,
			} );

			const blob = await response.blob();
			const url = window.URL.createObjectURL( blob );
			const a = document.createElement( 'a' );
			a.href = url;
			a.download = `import-analytics-${ new Date().toISOString().split( 'T' )[ 0 ] }.csv`;
			document.body.appendChild( a );
			a.click();
			window.URL.revokeObjectURL( url );
			a.remove();
		} catch ( error ) {
			console.error( 'Export failed:', error );
		}
	};

	return (
		<div className="agwp-pro-page agwp-pro-reports">
			<div className="agwp-pro-page__header">
				<div className="agwp-pro-page__header-content">
					<h1>{ __( 'Import Reports', 'analogwp-library' ) }</h1>
					<p className="agwp-pro-page__description">
						{ __( 'Track and analyze template imports from your library.', 'analogwp-library' ) }
					</p>
				</div>
				<div className="agwp-pro-page__header-actions">
					<SelectControl
						value={ dateRange }
						options={ [
							{ label: __( 'Last 7 days', 'analogwp-library' ), value: '7' },
							{ label: __( 'Last 30 days', 'analogwp-library' ), value: '30' },
							{ label: __( 'Last 90 days', 'analogwp-library' ), value: '90' },
							{ label: __( 'Last year', 'analogwp-library' ), value: '365' },
							{ label: __( 'All time', 'analogwp-library' ), value: 'all' },
						] }
						onChange={ handleDateRangeChange }
						__nextHasNoMarginBottom
					/>
					{/* <Button
						variant="secondary"
						onClick={ handleExport }
						icon="download"
					>
						{ __( 'Export CSV', 'analogwp-library' ) }
					</Button> */}
				</div>
			</div>

			{ isLoading ? (
				<div className="agwp-pro-loading">
					<Spinner />
					<span>{ __( 'Loading analytics...', 'analogwp-library' ) }</span>
				</div>
			) : (
				<>
					<StatsCards stats={ stats } />

					<div className="agwp-pro-reports__grid">
						<div className="agwp-pro-reports__main">
							<ImportsTable
								imports={ imports }
								pagination={ pagination }
								onPageChange={ handlePageChange }
								onPerPageChange={ handlePerPageChange }
							/>
						</div>
						<div className="agwp-pro-reports__sidebar">
							<TopTemplates templates={ topTemplates } />
						</div>
					</div>
				</>
			) }
		</div>
	);
};

export default Reports;
