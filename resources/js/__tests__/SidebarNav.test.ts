import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { defineComponent, h } from 'vue';

import SidebarNav from '@/components/layout/SidebarNav.vue';
import { navigation } from '@/config/navigation';

// Remplace le composant Link d'Inertia par une ancre simple.
const LinkStub = defineComponent({
    props: { href: { type: String, required: true } },
    emits: ['click'],
    setup(props, { slots, emit }) {
        // preventDefault : jsdom n'implémente pas la navigation entre documents.
        const onClick = (event: MouseEvent) => {
            event.preventDefault();
            emit('click', event);
        };

        return () => h('a', { href: props.href, onClick }, slots.default?.());
    },
});

function render(currentUrl: string) {
    return mount(SidebarNav, {
        props: { sections: navigation, currentUrl },
        global: { stubs: { Link: LinkStub } },
    });
}

describe('SidebarNav', () => {
    it('affiche toutes les sections en français', () => {
        const wrapper = render('/app');
        expect(wrapper.text()).toContain('Opérations');
        expect(wrapper.text()).toContain('Administration');
        expect(wrapper.text()).toContain('Tableau de bord');
        expect(wrapper.text()).toContain('Caisse');
        expect(wrapper.findAll('li')).toHaveLength(navigation.flatMap((s) => s.items).length);
    });

    it('marque la page courante et désactive les modules à venir', () => {
        const wrapper = render('/app');
        const dashboard = wrapper.get('[data-testid="nav-dashboard"]');
        expect(dashboard.element.tagName).toBe('A');
        expect(dashboard.attributes('aria-current')).toBe('page');

        const pos = wrapper.get('[data-testid="nav-pos"]');
        expect(pos.element.tagName).toBe('SPAN');
        expect(pos.attributes('aria-disabled')).toBe('true');
        expect(pos.text()).toContain('Bientôt');
    });

    it('émet un événement de navigation au clic', async () => {
        const wrapper = render('/app');
        await wrapper.get('[data-testid="nav-dashboard"]').trigger('click');
        expect(wrapper.emitted('navigate')).toHaveLength(1);
    });
});
