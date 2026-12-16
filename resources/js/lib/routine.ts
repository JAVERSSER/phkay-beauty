import type { TranslationKey } from '@/lib/translate';

/** The steps of App\Enums\RoutineStep. */
export type RoutineStep = 1 | 2 | 3 | 4;

export const routineSteps: RoutineStep[] = [1, 2, 3, 4];

export const routineNames: Record<RoutineStep, TranslationKey> = {
    1: 'Makeup remover and cleansing',
    2: 'Facial wash',
    3: 'Toner, essence and serum',
    4: 'Moisturizer and sunscreen',
};
