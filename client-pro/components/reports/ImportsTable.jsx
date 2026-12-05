/**
 * Imports Table Component
 *
 * Displays paginated table of import logs.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { __ } from '@wordpress/i18n';
import { Button, SelectControl } from '@wordpress/components';

/**
 * Format date for display.
 *
 * @param {string} dateString ISO date string.
 * @return {string} Formatted date string.
 */
const formatDate = ( dateString ) => {
	const date = new Date( dateString );
	return date.toLocaleDateString( undefined, {
		year: 'numeric',
		month: 'short',
		day: 'numeric',
		hour: '2-digit',
		minute: '2-digit',
	} );
};

/**
 * Get status badge class.
 *
 * @param {string} status Import status.
 * @return {string} CSS class name.
 */
const getStatusClass = ( status ) => {
	return status === 'success' ? 'is-success' : 'is-failed';
};

/**
 * Get import type badge class.
 *
 * @param {string} type Import type.
 * @return {string} CSS class name.
 */
const getTypeClass = ( type ) => {
	return type === 'local' ? 'is-local' : 'is-remote';
};

/**
 * Imports Table component.
 *
 * @param {Object}   props                Component props.
 * @param {Array}    props.imports        Array of import records.
 * @param {Object}   props.pagination     Pagination state.
 * @param {Function} props.onPageChange   Page change handler.
 * @param {Function} props.onPerPageChange Per page change handler.
 * @return {JSX.Element} ImportsTable component.
 */
const ImportsTable = ( { imports, pagination, onPageChange, onPerPageChange } ) => {
	const { page, perPage, totalPages, total } = pagination;

	return (
		<div className="agwp-pro-imports-table">
			<div className="agwp-pro-imports-table__header">
				<div className="agwp-pro-imports-table__header-left">
					<h3>{ __( 'All Imports', 'analogwp-library' ) }</h3>
					<span className="agwp-pro-imports-table__count">
						{ total.toLocaleString() } { __( 'total', 'analogwp-library' ) }
					</span>
				</div>
				<div className="agwp-pro-imports-table__header-right">
					<SelectControl
						label={ __( 'Per page:', 'analogwp-library' ) }
						value={ String( perPage ) }
						options={ [
							{ label: '10', value: '10' },
							{ label: '20', value: '20' },
							{ label: '50', value: '50' },
							{ label: '100', value: '100' },
						] }
						onChange={ ( value ) => onPerPageChange( parseInt( value, 10 ) ) }
						__nextHasNoMarginBottom
					/>
				</div>
			</div>

			{ imports.length === 0 ? (
				<div className="agwp-pro-imports-table__empty">
					<p>{ __( 'No imports recorded yet.', 'analogwp-library' ) }</p>
				</div>
			) : (
				<>
					<table className="agwp-pro-table">
						<thead>
							<tr>
								<th>{ __( 'Template', 'analogwp-library' ) }</th>
								<th>{ __( 'Type', 'analogwp-library' ) }</th>
								<th>{ __( 'Client', 'analogwp-library' ) }</th>
								<th>{ __( 'Status', 'analogwp-library' ) }</th>
								<th>{ __( 'Date', 'analogwp-library' ) }</th>
							</tr>
						</thead>
						<tbody>
							{ imports.map( ( item ) => (
								<tr key={ item.id }>
									<td className="agwp-pro-table__template">
										<strong>{ item.template_title || __( 'Untitled Template', 'analogwp-library' ) }</strong>
										<span className="agwp-pro-table__template-id">
											ID: { item.template_id }
										</span>
									</td>
									<td>
										<span className={ `agwp-pro-badge ${ getTypeClass( item.import_type ) }` }>
											{ item.import_type }
										</span>
									</td>
									<td className="agwp-pro-table__client">
										{ item.import_type === 'remote' ? (
											<>
												{ item.client_name && (
													<strong>{ item.client_name }</strong>
												) }
												{ item.client_site_url && (
													<a href={ item.client_site_url } target="_blank" rel="noopener noreferrer" className="agwp-pro-table__client-url">
														{ item.client_site_url }
													</a>
												) }
												{ ! item.client_name && ! item.client_site_url && '—' }
											</>
										) : (
											<span>{ __( 'Local', 'analogwp-library' ) }</span>
										) }
									</td>
									<td>
										<span className={ `agwp-pro-badge ${ getStatusClass( item.status ) }` }>
											{ item.status }
										</span>
									</td>
									<td className="agwp-pro-table__date">
										{ formatDate( item.created_at ) }
									</td>
								</tr>
							) ) }
						</tbody>
					</table>

					{ totalPages > 1 && (
						<div className="agwp-pro-pagination">
							<Button
								variant="secondary"
								disabled={ page <= 1 }
								onClick={ () => onPageChange( page - 1 ) }
							>
								{ __( '← Previous', 'analogwp-library' ) }
							</Button>
							<span className="agwp-pro-pagination__info">
								{ __( 'Page', 'analogwp-library' ) } { page } { __( 'of', 'analogwp-library' ) } { totalPages }
							</span>
							<Button
								variant="secondary"
								disabled={ page >= totalPages }
								onClick={ () => onPageChange( page + 1 ) }
							>
								{ __( 'Next →', 'analogwp-library' ) }
							</Button>
						</div>
					) }
				</>
			) }
		</div>
	);
};

export default ImportsTable;
