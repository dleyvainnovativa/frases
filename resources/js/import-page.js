import { request } from './editor/api';
import { Importer } from './importer';

const root = document.querySelector('#importar');

new Importer(root, {
    storeLabel: () => 'Crear el documento',
    phrasesLabel: (total) => (total === 1 ? 'Frase' : 'Frases'),
    store: async (answer) => {
        const { url } = await request('POST', root.dataset.url, answer);
        location.href = url;
    },
});
