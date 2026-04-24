export const state = {
    token: localStorage.getItem('sgpu_token') || '',
    user: null,
    cacheUsers: [],
    cacheAnnonces: [],
    cacheNotes: [],
    pager: { users: 1, annonces: 1, notes: 1 },
    pageSize: 8,
    confirmAction: null,
};
