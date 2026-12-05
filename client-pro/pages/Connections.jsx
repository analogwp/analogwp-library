/**
 * Connections Page Component
 *
 * Shows Connected Clients in Server mode or Connected Servers in Client mode.
 * Includes Add Connection form for Client mode.
 *
 * @package AnalogWP\CustomLibrary\Pro
 */

import { useState, useEffect, useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
	Spinner,
	Notice,
	Button,
	Modal,
	TextControl,
	TextareaControl,
	Icon,
} from '@wordpress/components';
import { update, trash } from '@wordpress/icons';
import apiFetch from '@wordpress/api-fetch';

/**
 * Connections page component.
 *
 * @return {JSX.Element} Connections page.
 */
const Connections = () => {
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ] = useState( null );
	const [ data, setData ] = useState( null );
	const [ showAddModal, setShowAddModal ] = useState( false );

	const isServer = window.agwpProAdmin?.isServer || false;
	const isClient = window.agwpProAdmin?.isClient || false;
	const mode = window.agwpProAdmin?.mode || 'standalone';

	const fetchConnections = useCallback( async () => {
		setLoading( true );
		setError( null );

		try {
			const response = await apiFetch( {
path: '/agwp-library-pro/v1/connections',
method: 'GET',
} );
			setData( response );
		} catch ( err ) {
			setError( err.message || __( 'Failed to load connections.', 'analogwp-library' ) );
		} finally {
			setLoading( false );
		}
	}, [] );

	useEffect( () => {
		fetchConnections();
	}, [ fetchConnections ] );

	/**
	 * Handle successful connection add.
	 *
	 * @param {Object} newData Updated connections data.
	 */
	const handleConnectionAdded = ( newData ) => {
		if ( newData?.connections ) {
			setData( ( prev ) => ( {
...prev,
connections: newData.connections,
} ) );
		} else {
			fetchConnections();
		}
		setShowAddModal( false );
	};

	/**
	 * Handle connection deletion.
	 *
	 * @param {number} connectionId Connection ID to remove from state.
	 */
	const handleConnectionDeleted = ( connectionId ) => {
		setData( ( prev ) => ( {
...prev,
connections: prev.connections.filter( ( c ) => c.id !== connectionId ),
		} ) );
	};

	/**
	 * Handle connection unblock (reinstate).
	 *
	 * @param {number} connectionId Connection ID that was unblocked.
	 */
	const handleConnectionUnblocked = ( connectionId ) => {
		// Move the connection from revoked to active
		const unblockedConnection = data?.revoked?.find( ( c ) => c.id === connectionId );
		if ( unblockedConnection ) {
			setData( ( prev ) => ( {
				...prev,
				connections: [ { ...unblockedConnection, status: 'active' }, ...( prev.connections || [] ) ],
				revoked: ( prev.revoked || [] ).filter( ( c ) => c.id !== connectionId ),
			} ) );
		}
	};

	/**
	 * Handle connection sync.
	 *
	 * @param {number} connectionId Connection ID.
	 * @param {Object} updatedData  Updated connection data.
	 */
	const handleConnectionSynced = ( connectionId, updatedData ) => {
		setData( ( prev ) => ( {
...prev,
connections: prev.connections.map( ( c ) =>
				c.id === connectionId
					? {
							...c,
							templateCount: updatedData.templateCount,
							lastSyncHuman: __( 'Just now', 'analogwp-library' ),
					  }
					: c
			),
		} ) );
	};

	if ( loading ) {
		return (
<div className="agwp-connections">
				<div className="agwp-connections__loading">
					<Spinner />
					<p>{ __( 'Loading connections...', 'analogwp-library' ) }</p>
				</div>
			</div>
		);
	}

	if ( error ) {
		return (
<div className="agwp-connections">
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			</div>
		);
	}

	if ( mode === 'standalone' ) {
		return (
<div className="agwp-connections">
				<Notice status="info" isDismissible={ false }>
					{ __( 'Connections are only available in Server or Client mode. Configure your mode in the Remote Library settings.', 'analogwp-library' ) }
				</Notice>
			</div>
		);
	}

	return (
<div className="agwp-connections">
			<div className="agwp-connections__header">
				<div className="agwp-connections__header-top">
					<h1>
						{ isServer
							? __( 'Connected Clients', 'analogwp-library' )
							: __( 'Connected Servers', 'analogwp-library' )
						}
					</h1>
					{ isClient && (
						<Button
							variant="primary"
							onClick={ () => setShowAddModal( true ) }
							className="agwp-connections__add-button"
						>
							{ __( 'Add Connection', 'analogwp-library' ) }
						</Button>
					) }
				</div>
				<p className="agwp-connections__description">
					{ isServer
						? __( 'Sites that are connected to your template library.', 'analogwp-library' )
						: __( 'Remote servers you are connected to for templates.', 'analogwp-library' )
					}
				</p>
			</div>

			{ data?.connections?.length === 0 ? (
<div className="agwp-connections__empty">
					<div className="agwp-connections__empty-icon">
						{ isServer ? '👥' : '🔗' }
					</div>
					<h3>
						{ isServer
							? __( 'No clients connected yet', 'analogwp-library' )
							: __( 'No servers connected yet', 'analogwp-library' )
						}
					</h3>
					<p>
						{ isServer
							? __( 'Share your connection code with other sites to let them access your template library.', 'analogwp-library' )
							: __( 'Add a server connection using a connection code to access remote templates.', 'analogwp-library' )
						}
					</p>
					{ isClient && (
						<Button
							variant="primary"
							onClick={ () => setShowAddModal( true ) }
							className="agwp-connections__add-button"
						>
							{ __( 'Add Connection', 'analogwp-library' ) }
						</Button>
					) }
				</div>
			) : (
<div className="agwp-connections__list">
					{ isServer ? (
<ClientsTable
							clients={ data.connections }
							onDelete={ handleConnectionDeleted }
						/>
					) : (
<ServersTable
							servers={ data.connections }
							onDelete={ handleConnectionDeleted }
							onSync={ handleConnectionSynced }
						/>
					) }
				</div>
			) }

			{ /* Show revoked clients section in Server mode */ }
			{ isServer && data?.revoked?.length > 0 && (
				<div className="agwp-connections__revoked-section">
					<h2>{ __( 'Revoked Clients', 'analogwp-library' ) }</h2>
					<p className="description">
						{ __( 'These clients have had their access revoked. You can unblock them to restore access.', 'analogwp-library' ) }
					</p>
					<RevokedClientsTable
						clients={ data.revoked }
						onUnblock={ handleConnectionUnblocked }
					/>
				</div>
			) }

			{ showAddModal && (
				<AddConnectionModal
					onClose={ () => setShowAddModal( false ) }
					onSuccess={ handleConnectionAdded }
				/>
			) }
		</div>
	);
};

/**
 * Add Connection Modal component.
 *
 * @param {Object}   props           Component props.
 * @param {Function} props.onClose   Close handler.
 * @param {Function} props.onSuccess Success handler.
 * @return {JSX.Element} Modal component.
 */
const AddConnectionModal = ( { onClose, onSuccess } ) => {
	const [ connectionName, setConnectionName ] = useState( '' );
	const [ connectionCode, setConnectionCode ] = useState( '' );
	const [ isSubmitting, setIsSubmitting ] = useState( false );
	const [ error, setError ] = useState( null );
	const [ success, setSuccess ] = useState( null );

	const handleSubmit = async ( e ) => {
		e.preventDefault();
		setIsSubmitting( true );
		setError( null );
		setSuccess( null );

		if ( ! connectionCode.trim() ) {
			setError( __( 'Connection code is required.', 'analogwp-library' ) );
			setIsSubmitting( false );
			return;
		}

		try {
			const response = await apiFetch( {
path: '/agwp-library-pro/v1/connections/add',
method: 'POST',
data: {
connection_name: connectionName.trim(),
					connection_code: connectionCode.trim(),
				},
			} );

			if ( response.success ) {
				setSuccess( response.message || __( 'Connection added successfully!', 'analogwp-library' ) );
				setTimeout( () => {
					onSuccess( response );
				}, 1000 );
			}
		} catch ( err ) {
			setError( err.message || __( 'Failed to add connection.', 'analogwp-library' ) );
		} finally {
			setIsSubmitting( false );
		}
	};

	return (
<Modal
			title={ __( 'Add Server Connection', 'analogwp-library' ) }
			onRequestClose={ onClose }
			className="agwp-connections__modal"
		>
			<form onSubmit={ handleSubmit }>
				{ error && (
					<Notice status="error" isDismissible={ false }>
						{ error }
					</Notice>
				) }
				{ success && (
					<Notice status="success" isDismissible={ false }>
						{ success }
					</Notice>
				) }

				<TextControl
					label={ __( 'Connection Name', 'analogwp-library' ) }
					help={ __( 'Optional. A friendly name to identify this connection.', 'analogwp-library' ) }
					value={ connectionName }
					onChange={ setConnectionName }
					placeholder={ __( 'e.g., Main Design System', 'analogwp-library' ) }
					disabled={ isSubmitting }
				/>

				<TextareaControl
					label={ __( 'Connection Code', 'analogwp-library' ) }
					help={ __( 'Paste the connection code from the server site.', 'analogwp-library' ) }
					value={ connectionCode }
					onChange={ setConnectionCode }
					placeholder={ __( 'Paste connection code here...', 'analogwp-library' ) }
					rows={ 4 }
					disabled={ isSubmitting }
					required
				/>

				<div className="agwp-connections__modal-actions">
					<Button
						variant="secondary"
						onClick={ onClose }
						disabled={ isSubmitting }
					>
						{ __( 'Cancel', 'analogwp-library' ) }
					</Button>
					<Button
						variant="primary"
						type="submit"
						isBusy={ isSubmitting }
						disabled={ isSubmitting || ! connectionCode.trim() }
					>
						{ isSubmitting
							? __( 'Connecting...', 'analogwp-library' )
							: __( 'Connect', 'analogwp-library' )
						}
					</Button>
				</div>
			</form>
		</Modal>
	);
};

/**
 * Clients table component (Server mode).
 *
 * @param {Object}   props          Component props.
 * @param {Array}    props.clients  Array of client connections.
 * @param {Function} props.onDelete Delete handler.
 * @return {JSX.Element} Clients table.
 */
const ClientsTable = ( { clients, onDelete } ) => {
	const [ deletingId, setDeletingId ] = useState( null );

	const handleRevoke = async ( clientId ) => {
		if ( ! window.confirm( __( 'Are you sure you want to revoke this client\'s access?', 'analogwp-library' ) ) ) {
return;
}

setDeletingId( clientId );

try {
await apiFetch( {
path: '/agwp-library-pro/v1/connections/' + clientId,
method: 'DELETE',
} );
onDelete( clientId );
} catch ( err ) {
// eslint-disable-next-line no-alert
alert( err.message || __( 'Failed to revoke access.', 'analogwp-library' ) );
} finally {
setDeletingId( null );
}
};

return (
<table className="agwp-connections__table wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th>{ __( 'Site', 'analogwp-library' ) }</th>
					<th>{ __( 'URL', 'analogwp-library' ) }</th>
					<th>{ __( 'Templates Used', 'analogwp-library' ) }</th>
					<th>{ __( 'Last Activity', 'analogwp-library' ) }</th>
					<th>{ __( 'Status', 'analogwp-library' ) }</th>
					<th>{ __( 'Actions', 'analogwp-library' ) }</th>
				</tr>
			</thead>
			<tbody>
				{ clients.map( ( client ) => (
					<tr key={ client.id }>
						<td>
							<strong>{ client.siteName }</strong>
						</td>
						<td>
							<a href={ client.siteUrl } target="_blank" rel="noopener noreferrer">
								{ client.siteUrl }
							</a>
						</td>
						<td>{ client.templateCount }</td>
						<td>{ client.lastSyncHuman }</td>
						<td>
							<span className={ 'agwp-status agwp-status--' + client.status }>
								{ client.status === 'active'
									? __( 'Active', 'analogwp-library' )
									: client.status
								}
							</span>
						</td>
						<td>
							<Button
								variant="secondary"
								isDestructive
								isSmall
								isBusy={ deletingId === client.id }
								disabled={ deletingId === client.id }
								onClick={ () => handleRevoke( client.id ) }
							>
								{ __( 'Revoke', 'analogwp-library' ) }
							</Button>
						</td>
					</tr>
				) ) }
			</tbody>
		</table>
	);
};

/**
 * Servers table component (Client mode).
 *
 * @param {Object}   props          Component props.
 * @param {Array}    props.servers  Array of server connections.
 * @param {Function} props.onDelete Delete handler.
 * @param {Function} props.onSync   Sync handler.
 * @return {JSX.Element} Servers table.
 */
const ServersTable = ( { servers, onDelete, onSync } ) => {
	const [ deletingId, setDeletingId ] = useState( null );
	const [ syncingId, setSyncingId ] = useState( null );

	const handleRemove = async ( serverId ) => {
		if ( ! window.confirm( __( 'Are you sure you want to remove this connection?', 'analogwp-library' ) ) ) {
			return;
		}

		setDeletingId( serverId );

		try {
			await apiFetch( {
				path: '/agwp-library-pro/v1/connections/' + serverId,
				method: 'DELETE',
			} );
			onDelete( serverId );
		} catch ( err ) {
			// eslint-disable-next-line no-alert
			alert( err.message || __( 'Failed to remove connection.', 'analogwp-library' ) );
		} finally {
			setDeletingId( null );
		}
	};

	const handleSync = async ( serverId ) => {
		setSyncingId( serverId );

		try {
			const response = await apiFetch( {
				path: '/agwp-library-pro/v1/connections/' + serverId + '/sync',
				method: 'POST',
			} );
			onSync( serverId, response );
		} catch ( err ) {
			// eslint-disable-next-line no-alert
			alert( err.message || __( 'Failed to sync connection.', 'analogwp-library' ) );
		} finally {
			setSyncingId( null );
		}
	};

	return (
		<table className="agwp-connections__table wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th>{ __( 'Server Name', 'analogwp-library' ) }</th>
					<th>{ __( 'URL', 'analogwp-library' ) }</th>
					<th>{ __( 'Templates', 'analogwp-library' ) }</th>
					<th>{ __( 'Last Sync', 'analogwp-library' ) }</th>
					<th>{ __( 'Status', 'analogwp-library' ) }</th>
					<th>{ __( 'Actions', 'analogwp-library' ) }</th>
				</tr>
			</thead>
			<tbody>
				{ servers.map( ( server ) => (
					<tr key={ server.id }>
						<td>
							<strong>{ server.name }</strong>
						</td>
						<td>
							<a href={ server.serverUrl } target="_blank" rel="noopener noreferrer">
								{ server.serverUrl }
							</a>
						</td>
						<td>{ server.templateCount }</td>
						<td>{ server.lastSyncHuman }</td>
						<td>
							<span className={ 'agwp-status agwp-status--' + server.status }>
								{ server.status === 'active'
									? __( 'Active', 'analogwp-library' )
									: server.status
								}
							</span>
						</td>
						<td className="agwp-connections__actions">
							<Button
								variant="secondary"
								isSmall
								isBusy={ syncingId === server.id }
								disabled={ syncingId === server.id || deletingId === server.id }
								onClick={ () => handleSync( server.id ) }
								title={ __( 'Sync Now', 'analogwp-library' ) }
								className="agwp-connections__action-btn agwp-connections__action-btn--sync"
							>
								<Icon icon={ update } size={ 18 } />
							</Button>
							<Button
								variant="secondary"
								isDestructive
								isSmall
								isBusy={ deletingId === server.id }
								disabled={ deletingId === server.id || syncingId === server.id }
								onClick={ () => handleRemove( server.id ) }
								title={ __( 'Remove', 'analogwp-library' ) }
								className="agwp-connections__action-btn agwp-connections__action-btn--remove"
							>
								<Icon icon={ trash } size={ 18 } />
							</Button>
						</td>
					</tr>
				) ) }
			</tbody>
		</table>
	);
};

/**
 * Revoked Clients table component (Server mode).
 *
 * @param {Object}   props           Component props.
 * @param {Array}    props.clients   Array of revoked client connections.
 * @param {Function} props.onUnblock Unblock handler.
 * @return {JSX.Element} Revoked clients table.
 */
const RevokedClientsTable = ( { clients, onUnblock } ) => {
	const [ unblockingId, setUnblockingId ] = useState( null );

	const handleUnblock = async ( clientId ) => {
		if ( ! window.confirm( __( 'Are you sure you want to unblock this client and restore their access?', 'analogwp-library' ) ) ) {
			return;
		}

		setUnblockingId( clientId );

		try {
			await apiFetch( {
				path: '/agwp-library-pro/v1/connections/' + clientId + '/unblock',
				method: 'POST',
			} );
			onUnblock( clientId );
		} catch ( err ) {
			// eslint-disable-next-line no-alert
			alert( err.message || __( 'Failed to unblock client.', 'analogwp-library' ) );
		} finally {
			setUnblockingId( null );
		}
	};

	return (
		<table className="agwp-connections__table agwp-connections__table--revoked wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th>{ __( 'Site', 'analogwp-library' ) }</th>
					<th>{ __( 'URL', 'analogwp-library' ) }</th>
					<th>{ __( 'Templates Used', 'analogwp-library' ) }</th>
					<th>{ __( 'Revoked', 'analogwp-library' ) }</th>
					<th>{ __( 'Status', 'analogwp-library' ) }</th>
					<th>{ __( 'Actions', 'analogwp-library' ) }</th>
				</tr>
			</thead>
			<tbody>
				{ clients.map( ( client ) => (
					<tr key={ client.id }>
						<td>
							<strong>{ client.siteName }</strong>
						</td>
						<td>
							<a href={ client.siteUrl } target="_blank" rel="noopener noreferrer">
								{ client.siteUrl }
							</a>
						</td>
						<td>{ client.templateCount }</td>
						<td>{ client.lastSyncHuman }</td>
						<td>
							<span className="agwp-status agwp-status--revoked">
								{ __( 'Revoked', 'analogwp-library' ) }
							</span>
						</td>
						<td>
							<Button
								variant="primary"
								isSmall
								isBusy={ unblockingId === client.id }
								disabled={ unblockingId === client.id }
								onClick={ () => handleUnblock( client.id ) }
							>
								{ __( 'Unblock', 'analogwp-library' ) }
							</Button>
						</td>
					</tr>
				) ) }
			</tbody>
		</table>
	);
};

export default Connections;
