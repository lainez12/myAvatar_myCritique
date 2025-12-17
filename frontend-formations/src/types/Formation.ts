export interface Formation {
    id: number;
    name: string;
    description: string | null;
    school: string;
    duration: string | null;
    status: 'PENDING' | 'PUBLISHED';
    link: string | null;
    author: {
        id: number;
        name: string;
    };
    critiques: Critique[];
}

export interface Critique {
    id: number;
    rating: number;
    comment: string;
    criteria: string[] | null;
    formation: string;
    author: {
        id: number;
    };
}

export interface HydraResponse<T> {
    'hydra:member': T[];
    'hydra:totalItems': number;
}
