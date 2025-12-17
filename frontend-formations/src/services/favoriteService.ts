import api from './api';
import type { Critique } from '../types/Formation';

export default {
    async getFavoritesCritiques(): Promise<Critique[]> {
        const response = await api.get('/favorites/critiques'); // Assuming this custom endpoint exists or similar
        return response.data['hydra:member'] || [];
    },

    // The instructions say "Permettre aux utilisateurs connectés de mettre en favori des objets".
    // Usually this means POST /favorites or POST /formations/{id}/favorite
    // The provided API schema has /api/favorites (GET) and /api/favorites/critiques (GET).
    // It doesn't explicitly show a POST to add a favorite in the provided text, but let's assume standard behavior or try to infer.
    // If no endpoint is documented for ADDING provided in the user prompt snippet, I might have to guess or use a custom one.
    // Wait, the API schema DOES show:
    // /api/favorites/critiques: GET
    // /api/favorites: GET
    // It does NOT show a POST to add.
    // Maybe it's a subresource on User? /api/users/{id}/favorites ?
    // "favorites": { "type": "array", "items": { "$ref": "#/components/schemas/Formation-user.read" } } on User resource.
    // So to add a favorite, maybe we PATCH the user to add the formation IRI to the favorites array?

    async toggleFavorite(userStartFavorites: string[], formationIri: string, userId: number): Promise<void> {
        // This is tricky without a dedicated endpoint, but usually we update the user relation.
        // Let's assume we maintain the list of favorite IRIs on the client and send the updated list to the user endpoint.
        let newFavorites = [...userStartFavorites];
        if (newFavorites.includes(formationIri)) {
            newFavorites = newFavorites.filter(iri => iri !== formationIri);
        } else {
            newFavorites.push(formationIri);
        }

        await api.patch(`/users/${userId}`, {
            favorites: newFavorites
        }, {
            headers: { 'Content-Type': 'application/merge-patch+json' }
        });
    }
};
