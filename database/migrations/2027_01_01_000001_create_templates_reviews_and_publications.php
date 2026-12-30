<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->string('slug', 60);
            $table->string('name', 120);
            $table->string('description', 500);
            $table->json('config');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['kind', 'slug']);
        });

        Schema::table('documents', function (Blueprint $table) {
            // The content template it started from. Later template changes do not affect it.
            $table->foreignId('document_template_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 500)->nullable()->after('email');
        });

        Schema::create('document_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            // Exactly what the reviewer reads and what approval publishes.
            $table->foreignId('document_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->json('settings');
            $table->text('comment')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // One row per document. Public pages read only from here and from the version it points to.
        Schema::create('document_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('document_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('visibility', 20);
            $table->boolean('allows_pdf')->default(true);
            $table->string('title');
            $table->string('excerpt', 500);
            $table->mediumText('search_text');
            $table->timestamp('first_published_at');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['visibility', 'published_at']);
        });

        Schema::create('perspective_publication', function (Blueprint $table) {
            $table->foreignId('document_publication_id')->constrained()->cascadeOnDelete();
            $table->foreignId('philosophical_perspective_id')->constrained()->cascadeOnDelete();
            $table->primary(['document_publication_id', 'philosophical_perspective_id'], 'perspective_publication_primary');
        });

        $this->insertTemplates();
    }

    public function down(): void
    {
        Schema::dropIfExists('perspective_publication');
        Schema::dropIfExists('document_publications');
        Schema::dropIfExists('document_reviews');
        Schema::table('users', fn(Blueprint $table) => $table->dropColumn('bio'));
        Schema::table('documents', fn(Blueprint $table) => $table->dropConstrainedForeignId('document_template_id'));
        Schema::dropIfExists('document_templates');
    }

    private function insertTemplates(): void
    {
        $visual = [
            ['reflexivo', 'Reflexivo', 'Letra amplia y tonos verdes, para leer con calma.', [
                'body_font' => 'Georgia',
                'heading_font' => 'Georgia',
                'size' => 12.5,
                'line_height' => 1.6,
                'align' => 'left',
                'text_color' => '#2f4143',
                'heading_color' => '#205d50',
                'accent_color' => '#c6a77d',
                'margin' => 27,
                'header' => false,
                'page_number' => 'bottom-center',
            ]],
            ['academico', 'Académico', 'Letra Times, texto justificado y márgenes de 2.54 cm.', [
                'body_font' => 'Times New Roman',
                'heading_font' => 'Times New Roman',
                'size' => 12,
                'line_height' => 1.6,
                'align' => 'justify',
                'text_color' => '#1a1a1a',
                'heading_color' => '#1a1a1a',
                'accent_color' => '#8a8a8a',
                'margin' => 25.4,
                'header' => true,
                'page_number' => 'top-right',
            ]],
            ['editorial', 'Editorial', 'Como un libro: texto justificado, títulos grandes y encabezado.', [
                'body_font' => 'Georgia',
                'heading_font' => 'Arial',
                'size' => 11,
                'line_height' => 1.5,
                'align' => 'justify',
                'text_color' => '#233b42',
                'heading_color' => '#184b41',
                'accent_color' => '#9a7443',
                'margin' => 24,
                'header' => true,
                'page_number' => 'bottom-right',
            ]],
        ];
        $content = [
            ['estudio', 'Estudio filosófico', 'Frase central, introducción y conclusiones. El asistente agrega las perspectivas que usted elija.', [
                'sections' => ['introduction', 'conclusions'],
                'perspectives' => [],
                'depth' => 'standard',
                'tone' => 'reflective',
                'instructions' => null,
                'style' => 'reflexivo',
            ]],
            ['reflexion', 'Reflexión breve', 'Una sola sección para escribir libremente.', [
                'sections' => ['custom:Reflexión'],
                'perspectives' => [],
                'depth' => 'brief',
                'tone' => 'reflective',
                'instructions' => null,
                'style' => 'editorial',
            ]],
            ['ensayo', 'Ensayo académico', 'Resumen, visiones kantiana y aristotélico-tomista, comparación, síntesis, conclusiones y referencias.', [
                'sections' => ['summary', 'introduction', 'perspectives', 'comparison', 'synthesis', 'conclusions', 'references'],
                'perspectives' => ['kantiana', 'aristotelico-tomista'],
                'depth' => 'deep',
                'tone' => 'academic',
                'instructions' => null,
                'style' => 'academico',
            ]],
        ];

        foreach (['visual' => $visual, 'content' => $content] as $kind => $templates) {
            foreach ($templates as $position => [$slug, $name, $description, $config]) {
                DB::table('document_templates')->insert([
                    'kind' => $kind,
                    'slug' => $slug,
                    'name' => $name,
                    'description' => $description,
                    'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
                    'position' => $position,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
