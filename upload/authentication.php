<?php

require_once( "libs/Database/Database.php" );


// Function to extract the bearer token from the Authorization header
function getBearerToken()
{
/*
    $headers = null;

    // Check if the Authorization header is set
    if ( isset( $_SERVER[ 'HTTP_AUTHORIZATION' ] ) ) {
        $headers = trim( $_SERVER[ 'HTTP_AUTHORIZATION' ] );
    }
    elseif ( isset( $_SERVER[ 'REDIRECT_HTTP_AUTHORIZATION' ] ) ) {
        // For certain server configurations like Apache
        $headers = trim( $_SERVER[ 'REDIRECT_HTTP_AUTHORIZATION' ] );
    }
    else {
        echo "ERROR: no HTTP_AUTHORIZATION header found!";
    }
*/

    $headers    = getallheaders();
    $authHeader = $headers[ "Authorization" ] ?? NULL;

    // If the Authorization header exists, extract the Bearer token
    if ( $authHeader && preg_match( '/Bearer\s(\S+)/', $authHeader, $matches ) ) {
        return $matches[1]; // Return the token
    }

    return null; // Return null if no token found
}

// Validate the Bearer token
function validateBearerToken( $token, $moduleName )
{
    global $conn;

    try {
        // token and module name are provided by the client, so they must never become part of the query itself
        $statement = mysqli_prepare( $conn, "SELECT 1
                                               FROM users u
                                               JOIN user_data ud ON (u.identifier = ud.identifier)
                                               JOIN modules m ON (u.identifier = m.owner)
                                              WHERE ud.api_key = ?
                                                AND m.name = ?
                                              LIMIT 1" );
        if ( !$statement ) {
            throw new Exception( mysqli_error( $conn ) );
        }

        mysqli_stmt_bind_param( $statement, "ss", $token, $moduleName );

        if ( !mysqli_stmt_execute( $statement ) || !mysqli_stmt_store_result( $statement ) ) {
            throw new Exception( mysqli_stmt_error( $statement ) );
        }

        return mysqli_stmt_num_rows( $statement ) === 1;
    }
    catch ( Exception $e ) {
        // don't send any database details to the client
        error_log( "validateBearerToken: " . $e->getMessage() );
    }

    return false;
}

function authenticateBasic( $moduleName )
{
    // Basic authentication
    global $valid_username;
    global $valid_password;

    if ( $_SERVER[ 'PHP_AUTH_USER' ] !== $valid_username || $_SERVER[ 'PHP_AUTH_PW' ] !== $valid_password ) {
        // Send authentication headers if credentials are invalid
        header( 'WWW-Authenticate: Basic realm="Restricted Area"' );
        header( 'HTTP/1.0 401 Unauthorized' );

        echo "You are not authorized to access this resource.\n";
        exit;
    }

    // user has been authentication successfully
    return $token;
}

function authenticateBearer( $moduleName )
{
    // Bearer authentication
    $token = getBearerToken();

    if ( !$token ) {
        // If no token is provided, return a 401 Unauthorized response
        header( 'HTTP/1.1 401 Unauthorized' );
        echo json_encode( ['error' => 'Token not provided.'] );

        exit;
    }

    if ( !validateBearerToken( $token, $moduleName ) ) {
        // If the token is invalid, return a 403 Forbidden response
        header( 'HTTP/1.1 403 Forbidden' );
        echo json_encode( ['error' => 'Invalid token.'] );

        exit;
    }

    // user has been authentication successfully
}

?>
