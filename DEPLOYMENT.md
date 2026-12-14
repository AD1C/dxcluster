# dxcluster.info Website Deployment

This document describes the website source package, its external
requirements, generated files, and a clean deployment procedure.

**Source package audited:** `dxcluster-2026-12-14.zip`\
**Inventory:** 37 files\
**Scope:** Website files only. The local Perl utilities used to test
nodes and produce status pages are not part of this ZIP.

## 1. Source files included in the ZIP

All paths below are relative to the website document root.

### Website root and shared components

  -----------------------------------------------------------------------
  File                                Purpose
  ----------------------------------- -----------------------------------
  `.htaccess`                         Root Apache/cPanel PHP handler
                                      configuration

  `index.php`                         Website home page

  `header.php`                        Shared site header and navigation

  `footer.php`                        Shared site footer

  `page_start.php`                    Shared page opening, metadata, CSS,
                                      and header inclusion

  `page_end.php`                      Shared page closing and footer
                                      inclusion

  `dxcluster-header.png`              Header graphic

  `dxcluster.ico`                     Site favicon

  `js/generate_address_script.js`     JavaScript utility file; no
                                      reference to it was found in the
                                      other files in this ZIP

  `css/dxc-common.css`                Common site styles

  `css/index.css`                     Home page styles
  -----------------------------------------------------------------------

### Telnet directory

  -----------------------------------------------------------------------
  File                                Purpose
  ----------------------------------- -----------------------------------
  `telnet/.htaccess`                  Download handling and
                                      access/configuration rules for this
                                      directory

  `telnet/index.php`                  Telnet directory page

  `telnet/telnet.php`                 Telnet directory database query and
                                      display

  `telnet/results.php`                Submission processing/results

  `telnet/submit.php`                 Node submission form

  `telnet/captcha_code_file.php`      CAPTCHA image generation

  `telnet/adif.php`                   ADIF/DXCC entity data and lookup
                                      support

  `telnet/software_types.php`         Software statistics page

  `telnet/regenerate.php`             Regeneration entry point for
                                      downloadable data files

  `telnet/generate_files.php`         Generates DX4WIN and cluster data
                                      files

  `telnet/export.php`                 Generates the active-node CSV
                                      export

  `telnet/nodes.php`                  Authenticated JSON API used by the
                                      local Perl client utilities

  `telnet/monofont.ttf`               TrueType font used by CAPTCHA
                                      generation

  `telnet/js/telnet.js`               Telnet directory JavaScript

  `telnet/css/telnet.css`             Telnet directory styles

  `telnet/css/results.css`            Submission results styles

  `telnet/css/submit.css`             Submission form styles
  -----------------------------------------------------------------------

### Other website sections

  File                                Purpose
  ----------------------------------- ---------------------------------
  `RFNodes/rfnodes.php`               RF Nodes directory
  `RFNodes/css/rfnodes.css`           RF Nodes styles
  `WebDXCluster/webcluster.php`       Web Cluster directory
  `WebDXCluster/css/webcluster.css`   Web Cluster directory styles
  `DXC_Software/dxcsoft.php`          DX Cluster software directory
  `DXResources/dxresources.php`       DX Cluster resources page
  `DXResources/css/dxresources.css`   DX Resources styles
  `Filters/filters.php`               Telnet filters information page
  `Filters/css/filters.css`           Filters page styles

## 2. External requirements

These are required for the website but are not included in the ZIP.

### Server configuration

-   `/home/ad1ccus1/db_config.php` --- database configuration file. It
    defines `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME`. Keep this
    file outside the Git repository and website source package.
-   MySQL database containing the `dxcluster` table and the fields used
    by the website.
-   PHP with the MySQLi extension.
-   PHP `mysqlnd` support is needed for `mysqli_stmt_get_result()`,
    which is used by the site.
-   PHP GD extension with FreeType support for CAPTCHA generation
    (`imagettftext()`).
-   PHP sessions, used by the submission and CAPTCHA workflow.
-   A working PHP `mail()` configuration for submission-related email
    notifications.
-   Apache/cPanel-compatible `.htaccess` handling, including the
    directives in `telnet/.htaccess`.

### Third-party browser libraries

`telnet/software_types.php` loads these libraries from jsDelivr at
runtime:

-   Chart.js
-   chartjs-plugin-datalabels

The browser therefore needs access to jsDelivr for the charts on that
page.

## 3. Generated files not included in the ZIP

Generated files should be recreated or copied into place during
deployment. They are not part of the 37-file source inventory.

### 3.1 Files generated by `telnet/regenerate.php`

`telnet/regenerate.php` includes `adif.php`, `generate_files.php`, and
`export.php`. In addition, `telnet/results.php` includes `export.php`
after a node record is added or updated, so the active-node CSV is
refreshed after submissions as well as during a full regeneration.
The generator scripts create the
following files in the `telnet/` directory:

  ------------------------------------------------------------------------------------
  Generated file                 Generator                     Notes
  ------------------------------ ----------------------------- -----------------------
  `telnet/DX4WIN.TCP`            `telnet/generate_files.php`   DX4WIN node list

  `telnet/DX4WIN.KCP`            `telnet/generate_files.php`   DX4WIN node list with
                                                               keep-alive

  `telnet/DXCLUSTERS.DAT`        `telnet/generate_files.php`   Cluster node data

  `telnet/TRCLUSTER.DAT`         `telnet/generate_files.php`   TR4 cluster node list

  `telnet/DXCLUSTER_NODES.CSV`   `telnet/export.php`           CSV export of records
                                                               where `Active = 'Yes'`
  ------------------------------------------------------------------------------------

The four files generated by `generate_files.php` are built from the
`dxcluster` table. The CSV export explicitly selects active records
(`Active = 'Yes'`).

Run `telnet/regenerate.php` after deploying the source files and
confirming database access. It writes the generated files into the
`telnet/` directory. The directory's `.htaccess` configures the `.DAT`,
`.TCP`, and `.KCP` files as downloads.

### 3.2 Status files generated by the separate node-checking workflow

These files are intentionally not included in the ZIP:

  -----------------------------------------------------------------------
  Generated file          Directory               Notes
  ----------------------- ----------------------- -----------------------
  `DXCLUSTER.php`         `telnet/`               Generated DX Cluster
                                                  node status page

  `DXCLUSTER.css`         `telnet/`               Stylesheet associated
                                                  with the generated DX
                                                  Cluster status page

  `WEBCLUSTERS.php`       `WebDXCluster/`         Generated Web Cluster
                                                  status page

  `WEBCLUSTERS.css`       `WebDXCluster/`         Stylesheet associated
                                                  with the generated Web
                                                  Cluster status page
  -----------------------------------------------------------------------

These four status files are **not** generated by
`telnet/regenerate.php`. They belong to the separate
node-checking/status-generation workflow. Generate them using that
workflow and deploy the resulting files to the directories shown above.

The local Perl checking utilities run on the development PC, not on the
web server. They are not included in this website ZIP.

## 4. Clean deployment procedure

1.  Check out or obtain the approved website source revision from Git.
2.  Back up the current server website, including generated files that
    must be preserved.
3.  Install the website source files into the server's website document
    root, preserving the directory structure shown in this manifest.
    Be sure to deploy `telnet/nodes.php`; the local Perl clients depend
    on this endpoint even though it is not used to display a website page.
4.  Confirm that `/home/ad1ccus1/db_config.php` exists on the server, is
    readable by PHP, and contains the correct database settings. Do not
    copy database credentials into the website repository.
5.  Confirm the PHP extensions and server requirements listed in Section
    2.
6.  Run the separate local node-checking/status-generation workflow.
    Copy its four generated status files into `telnet/` and
    `WebDXCluster/`.
7.  Run `telnet/regenerate.php` to create the five downloadable data
    files listed in Section 3.1.
8.  Verify the `nodes.php` API using an authenticated request from a local
    Perl client; confirm that it returns the expected JSON response. Do
    not put API tokens or other credentials in the deployment package.
9.  Verify the home page and each section: Telnet Directory, Web
    Clusters, DXC Software, DXC Resources, RF Nodes, and Filters.
10. Verify the submission form, CAPTCHA image, database-backed listings,
    email notifications, status-page links, and generated downloads.
11. Check the server error log for PHP warnings, missing files, database
    errors, or permission problems.

**Important:** The status pages and download files are generated
outputs, not source files. Do not assume that deploying the ZIP alone
will create them.

## 5. Git and maintenance guidance

-   Track the 37 maintained website source files listed in Section 1,
    including `telnet/nodes.php`.
-   Do not commit `db_config.php` or database credentials.
-   Keep generated status pages and generated download files out of the
    source inventory unless there is a deliberate decision to version
    generated snapshots.
-   Keep the local Perl node-checking utilities in their own development
    workflow/repository, separate from the website source deployment.
-   Update this manifest whenever source files, generated outputs,
    external dependencies, or deployment steps change.

## 6. Audit notes and items to verify

-   The inventory above is based on the contents of
    `dxcluster-2026-12-14.zip`; it does not prove that every file on the
    live server or every external dependency has been captured.
-   `js/generate_address_script.js` is present in the ZIP, but no
    reference to it was found in the other files in the ZIP. It is
    listed rather than omitted; verify whether it is still needed before
    removing it.
-   `telnet/nodes.php` is an authenticated JSON API endpoint for the local
    Perl client utilities. It must be included in the website deployment
    package and deployed alongside the other files in `telnet/`. It is not
    a generated file and is not a browser-facing directory page.
-   The ZIP does not contain the code that generates `DXCLUSTER.php`,
    `DXCLUSTER.css`, `WEBCLUSTERS.php`, or `WEBCLUSTERS.css`. Their
    production and upload steps therefore need to remain documented in
    the separate node-checking workflow.
-   The exact MySQL schema is not included in the ZIP. The live database
    must retain the table and columns expected by the PHP pages and
    generation scripts.
