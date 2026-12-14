/**
 * Nom d'une cyclofiche affiché dans l'application : son titre, sinon sa catégorie.
 * La référence (F-AAAA-MM-NN) n'est pas affichée côté cyclistes (réservée au back-office).
 */
export function issueLabel(issue) {
    const title = (issue?.title ?? '').trim();
    if (title) {
        return title;
    }
    const category = typeof issue?.category === 'string' ? issue.category : issue?.category?.libelle;
    return (category ?? '').trim() || 'Cyclofiche';
}
