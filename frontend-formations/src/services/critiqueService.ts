import api from './api';
import type { Critique } from '../types/Formation';

export default {
    async create(data: Partial<Critique>): Promise<Critique> {
        const response = await api.post<Critique>('/critiques', data);
        return response.data;
    },

    async delete(id: number): Promise<void> {
        await api.delete(`/critiques/${id}`);
    }
};
