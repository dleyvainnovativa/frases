@extends('layouts.base')
@section('title', 'Identidad visual')

@section('body')
    <main class="page mx-auto">
        <article class="document-sheet">
            <header class="document-heading">
                <h2>La dignidad humana y el bien común</h2>
                <p>Una reflexión desde la filosofía y la fe</p>
            </header>
            <section class="document-section">
                <h3>Frase central</h3>
                <div class="document-body"><blockquote>“El respeto a la dignidad de cada persona nos engrandece.”</blockquote></div>
            </section>
            <section class="document-section">
                <h3>Visión kantiana</h3>
                <div class="document-body">
                    <p>Desde la perspectiva de Kant, la dignidad de la persona no depende de su utilidad, de sus logros ni de su posición social. Es un valor inherente a todo ser humano.</p>
                    <ul><li>La persona como fin en sí misma.</li><li>El respeto como deber moral.</li></ul>
                </div>
            </section>
        </article>
        <form class="auth-sheet mx-auto mt-5" onsubmit="return false">
            <x-form.input name="muestra" label="Campo de texto" value="Texto de muestra" help="Texto de ayuda." />
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="button">Principal</button>
                <button class="btn btn-secondary" type="button">Secundario</button>
                <button class="btn btn-outline-danger" type="button">Eliminar</button>
            </div>
        </form>
    </main>
@endsection
