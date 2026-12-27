export type User = {
    id: string;
    full_name: string;
    email: string;
};

export type Auth = {
    user: User | null;
};
