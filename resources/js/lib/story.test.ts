import { expect, test } from 'vite-plus/test';
import { personAt, STORY_CAST } from './story';

test('names the person the film is about', () => {
    expect(personAt(0)).toBeNull();
    expect(STORY_CAST.map(({ from }) => personAt(from))).toEqual(
        STORY_CAST.map(({ name }) => name),
    );
    expect(personAt(125)).toBeNull();
    expect(personAt(140.5)).toBe('nila');
    expect(personAt(204)).toBeNull();
});
