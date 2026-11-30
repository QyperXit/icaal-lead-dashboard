<?php

use Illuminate\Database\Eloquent\Model;

it('prevents lazy loading outside production so N+1 queries fail loudly', function () {
    expect(app()->isProduction())->toBeFalse()
        ->and(Model::preventsLazyLoading())->toBeTrue();
});
