<?php

// Cookie-authenticated API routes must also run the web middleware group so
// Laravel decrypts cookies and validates CSRF tokens on state-changing calls.
