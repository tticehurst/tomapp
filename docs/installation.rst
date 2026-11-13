Installation
============

This guide covers the Docker-based setup for Tomapp.

Prerequisites
-------------

* Git
* Docker with Compose support
* A host port available for the application

Setup
-----

#. Clone the repository and enter the project directory.
#. Copy the application configuration into ``compose.yaml``.
#. Generate an application key:

   .. code-block:: sh

      php artisan key:generate --show

#. Set ``APP_KEY`` to the generated value.
#. Set ``APP_URL`` to the host address and port used to access the application.
#. Start the services:

   .. code-block:: sh

      docker compose up -d

The application is then available at the configured ``APP_URL``.

Useful commands
---------------

Follow application logs:

.. code-block:: sh

   docker compose logs -f

Stop the services:

.. code-block:: sh

   docker compose down

Run the test suite inside the application container:

.. code-block:: sh

   docker compose exec app php artisan test
