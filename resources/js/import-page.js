import { request } from './editor/api';
import { Importer } from './importer';

const root = document.querySelector('#importar');

new Importer(root, {
    storeLabel: () => 'Crear el documento',
    store: async (texts) => {
        const { url } = await request('POST', root.dataset.url, { texts });
        location.href = url;
    },
});
