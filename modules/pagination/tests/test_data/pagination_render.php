<?php
// Renders pagination whose view is missing, for Kohana_PaginationTest
require __DIR__.'/../../../unittest/bootstrap.php';

echo Pagination::factory(['total_items' => 100, 'view' => 'unittest/no_such_view'], new Request('items'));
