#!/usr/bin/python3

import hashlib
import json
import os
import shutil
import sys


def calculate_checksum(file_path, algorithm='sha256'):
    """
    Calculate the checksum of a file using a specified algorithm.

    :param file_path: Path to the file.
    :param algorithm: Hashing algorithm (default is 'sha256'). Options: 'md5', 'sha1', 'sha256', etc.
    :return: Checksum as a hexadecimal string.
    """
    hash_func = hashlib.new(algorithm)

    # Read the file in chunks to handle large files efficiently
    with open(file_path, 'rb') as f:
        while chunk := f.read(8192):  # Read in 8KB chunks
            hash_func.update(chunk)

    return hash_func.hexdigest()


def generate_index( repository_path ):
    index = { "modules": [] }

    for module_name in sorted( os.listdir( repository_path ) ):
        module_directory = os.path.join( repository_path, module_name )

        if os.path.isdir( module_directory ):
            versions = os.listdir( module_directory )

            # Filter to include only folders
            #versions = [ item for item in versions if os.path.isdir( os.path.join( module_directory, item ) ) ]

            # Sort the folders alphabetically, reversed if specified
            versions.sort( reverse=True )

            for version in versions:
                version_path = os.path.join( module_directory, version )

                if os.path.isdir( version_path ):
                    metadata_path = os.path.join( version_path, "module.json" )

                    if os.path.exists( metadata_path ):
                        archive_path = os.path.join( version_path, "module.tar.gz" )
                        try:
                            with open( metadata_path ) as f:
                                module = json.load( f )
                            module[ "checksum" ] = calculate_checksum( archive_path )
                        except (OSError, ValueError, KeyError, json.JSONDecodeError) as error:
                            print( f"Error: {metadata_path}: {error}" )
                            continue

                        index[ "modules" ].append( {
                            "name": module[ "name_short" ],
                            "version": module[ "version" ],
                            "checksum": module[ "checksum" ],
                            "name_full": module[ "name" ],
                            "description": module[ "description" ],
                            "path": f"/{module_name}/{version}/module.json"
                        } )
    return index

if __name__ == "__main__":
    basePath = ""

    if len( sys.argv ) == 2:
        basePath = sys.argv[1] + "/"

    if len( sys.argv ) > 2:
        print( f"Invalid number of arguments provided! Expected 1 received {len(sys.argv) - 1}" )
        exit( -1 )

    repositoryPath = basePath + "modules"

    # Generate and save the index.json
    index = generate_index( repositoryPath )

    with open( os.path.join( repositoryPath, "index.json" ), "w" ) as f:
        json.dump( index, f, indent=2 )

    shutil.copyfile( repositoryPath + "/index.json", repositoryPath + "/index.html" )

    print( "Index generation complete." )

