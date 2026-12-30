<?php

namespace Database\Seeders;

use App\Models\PhilosophicalPerspective;
use Illuminate\Database\Seeder;

class PhilosophicalPerspectiveSeeder extends Seeder
{
    /** Existing rows are left alone, so running it again never undoes an administrator's edits. */
    public function run(): void
    {
        foreach ($this->perspectives() as $index => $perspective) {
            PhilosophicalPerspective::firstOrCreate(
                ['slug' => $perspective['slug']],
                [...$perspective, 'position' => $index + 1],
            );
        }
    }

    private function perspectives(): array
    {
        return [
            [
                'name' => 'Visión kantiana',
                'slug' => 'kantiana',
                'description' => 'Examina la frase desde la autonomía, el deber y la dignidad de la persona como fin en sí misma.',
                'ai_instructions' => 'Analiza la frase con las categorías de la ética crítica de Kant: buena voluntad, deber, máxima, imperativo categórico, autonomía y dignidad. Distingue entre actuar conforme al deber y actuar por deber. No reduzcas a Kant a un formalismo vacío ni le atribuyas razonamientos basados en las consecuencias.',
                'objectives' => ['Identificar la máxima implícita en la frase', 'Valorar si puede quererse como ley universal', 'Explicar qué implica para la dignidad de la persona'],
                'recommended_sources' => ['Immanuel Kant, Fundamentación de la metafísica de las costumbres', 'Immanuel Kant, Crítica de la razón práctica', 'Immanuel Kant, La metafísica de las costumbres'],
            ],
            [
                'name' => 'Visión aristotélica',
                'slug' => 'aristotelica',
                'description' => 'Interpreta la frase a partir de la virtud, el fin propio del ser humano y la vida buena en comunidad.',
                'ai_instructions' => 'Analiza la frase con los conceptos de Aristóteles: fin, felicidad (eudaimonía), virtud, término medio, prudencia, hábito y comunidad política. Mantén la lectura dentro de la filosofía griega y no introduzcas nociones cristianas posteriores.',
                'objectives' => ['Identificar el bien o fin al que apunta la frase', 'Relacionarla con las virtudes pertinentes', 'Mostrar su dimensión práctica y política'],
                'recommended_sources' => ['Aristóteles, Ética nicomáquea', 'Aristóteles, Política', 'Aristóteles, Metafísica'],
            ],
            [
                'name' => 'Visión tomista',
                'slug' => 'tomista',
                'description' => 'Estudia la frase desde la síntesis de Tomás de Aquino entre razón, ley natural y fe.',
                'ai_instructions' => 'Analiza la frase con las categorías de Tomás de Aquino: ley eterna, ley natural, virtudes cardinales y teologales, bien común, acto humano y fin último. Separa los argumentos de razón de los que dependen de la revelación.',
                'objectives' => ['Situar la frase en el orden del bien y del fin último', 'Relacionarla con la ley natural y las virtudes', 'Distinguir argumentos filosóficos y teológicos'],
                'recommended_sources' => ['Tomás de Aquino, Suma teológica', 'Tomás de Aquino, Suma contra los gentiles', 'Tomás de Aquino, Cuestiones disputadas sobre la verdad'],
            ],
            [
                'name' => 'Visión aristotélico-tomista',
                'slug' => 'aristotelico-tomista',
                'description' => 'Integra la ética de la virtud de Aristóteles con su desarrollo en Tomás de Aquino.',
                'ai_instructions' => 'Analiza la frase desde la tradición aristotélico-tomista: naturaleza, acto y potencia, causas, virtud, ley natural y bien común. Señala qué proviene de Aristóteles, qué aporta Tomás de Aquino y dónde difieren.',
                'objectives' => ['Explicar la continuidad entre ambos autores', 'Señalar sus diferencias relevantes para la frase', 'Aplicar la noción de bien común'],
                'recommended_sources' => ['Aristóteles, Ética nicomáquea', 'Tomás de Aquino, Suma teológica', 'Tomás de Aquino, Comentario a la Ética a Nicómaco'],
            ],
            [
                'name' => 'Visión católica',
                'slug' => 'catolica',
                'description' => 'Contrasta la frase con la enseñanza de la Iglesia católica sobre la persona, la moral y la vida en Dios.',
                'ai_instructions' => 'Analiza la frase a la luz de la Sagrada Escritura, la Tradición y el Magisterio. Distingue la doctrina oficial de la opinión teológica y de la interpretación propia. No indiques números de párrafo ni citas textuales que no puedas comprobar: márcalos como referencia por verificar.',
                'objectives' => ['Relacionar la frase con la dignidad de la persona creada a imagen de Dios', 'Señalar coincidencias y tensiones con la doctrina', 'Separar doctrina oficial e interpretación'],
                'recommended_sources' => ['Sagrada Escritura', 'Catecismo de la Iglesia Católica', 'Concilio Vaticano II, Gaudium et spes'],
            ],
            [
                'name' => 'Doctrina Social de la Iglesia',
                'slug' => 'doctrina-social-de-la-iglesia',
                'description' => 'Aplica a la frase los principios de dignidad, bien común, solidaridad y subsidiariedad.',
                'ai_instructions' => 'Analiza la frase con los principios de la Doctrina Social de la Iglesia: dignidad de la persona, bien común, destino universal de los bienes, subsidiariedad, participación y solidaridad. Evita la lectura partidista. No indiques números de párrafo ni citas textuales que no puedas comprobar: márcalos como referencia por verificar.',
                'objectives' => ['Identificar los principios sociales implicados', 'Explicar consecuencias para la vida social, económica y política', 'Relacionarlos con documentos del Magisterio social'],
                'recommended_sources' => ['Compendio de la Doctrina Social de la Iglesia', 'León XIII, Rerum novarum', 'Juan Pablo II, Centesimus annus', 'Francisco, Fratelli tutti'],
            ],
            [
                'name' => 'Visión estoica',
                'slug' => 'estoica',
                'description' => 'Lee la frase desde el dominio de sí, la virtud como único bien y la vida conforme a la naturaleza.',
                'ai_instructions' => 'Analiza la frase con los conceptos estoicos: lo que depende de nosotros, la virtud como único bien, los indiferentes, las pasiones, el juicio y la comunidad universal. No confundas el estoicismo con la insensibilidad ni con la autoayuda contemporánea.',
                'objectives' => ['Distinguir lo que depende y lo que no depende de la persona', 'Relacionar la frase con el juicio y la virtud', 'Proponer un ejercicio de reflexión coherente con la escuela'],
                'recommended_sources' => ['Epicteto, Enquiridión', 'Marco Aurelio, Meditaciones', 'Séneca, Cartas a Lucilio'],
            ],
            [
                'name' => 'Visión existencialista',
                'slug' => 'existencialista',
                'description' => 'Aborda la frase desde la libertad, la elección, la angustia y la búsqueda de sentido.',
                'ai_instructions' => 'Analiza la frase con los temas del existencialismo: libertad, responsabilidad, angustia, autenticidad y sentido. Indica a qué autor corresponde cada idea y distingue el existencialismo creyente de Kierkegaard del existencialismo ateo de Sartre.',
                'objectives' => ['Mostrar qué elección o responsabilidad plantea la frase', 'Contrastar al menos dos autores de la corriente', 'Explorar su relación con la autenticidad'],
                'recommended_sources' => ['Søren Kierkegaard, Temor y temblor', 'Jean-Paul Sartre, El existencialismo es un humanismo', 'Gabriel Marcel, Ser y tener'],
            ],
            [
                'name' => 'Visión personalista',
                'slug' => 'personalista',
                'description' => 'Considera la frase desde la persona como ser único, relacional y abierto a la entrega.',
                'ai_instructions' => 'Analiza la frase desde el personalismo: la persona como sujeto irrepetible, la relación, el encuentro, la comunidad y el don de sí. Contrasta esta visión con el individualismo y el colectivismo.',
                'objectives' => ['Explicar cómo entiende la frase a la persona', 'Destacar su dimensión relacional', 'Contrastarla con visiones individualistas y colectivistas'],
                'recommended_sources' => ['Emmanuel Mounier, El personalismo', 'Karol Wojtyła, Persona y acción', 'Martin Buber, Yo y tú'],
            ],
        ];
    }
}
