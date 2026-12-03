<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('city');
            $t->string('focus')->nullable();          // the entity the user picked when several matched
            $t->string('status')->default('draft');   // draft | needs_input | ready
            $t->string('slug')->nullable()->unique();
            $t->timestamps();
        });
        Schema::create('sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('type');                        // url | social | google | pdf | image | search | manual
            $t->string('ref', 1000)->nullable();       // url or storage path
            $t->longText('content')->nullable();
            $t->string('status')->default('pending');  // pending | ok | blocked | failed
            $t->text('error')->nullable();
            $t->timestamps();
        });
        Schema::create('facts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $t->string('key');
            $t->text('value');
            $t->string('status')->default('confirmed'); // confirmed | conflict | rejected
            $t->boolean('by_user')->default(false);
            $t->timestamps();
        });
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('kind');                         // candidate
            $t->text('prompt');
            $t->json('options')->nullable();
            $t->text('answer')->nullable();
            $t->timestamps();
        });
        Schema::create('sites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->json('warnings')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });
        Schema::create('site_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('site_id')->constrained()->cascadeOnDelete();
            $t->string('type');                         // hero | about | services | gallery | contact
            $t->json('content');
            $t->json('previous')->nullable();           // one-level undo
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['site_sections', 'sites', 'questions', 'facts', 'sources', 'businesses'] as $t) Schema::dropIfExists($t);
    }
};
