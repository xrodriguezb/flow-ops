import { createApp } from 'vue'

/**
 * Runs a composable inside a real component setup context so lifecycle
 * hooks and injections behave the same as they would in the app.
 */
export function withSetup<T>(composable: () => T): [T, ReturnType<typeof createApp>] {
  let result!: T
  const testApp = createApp({
    setup() {
      result = composable()
      return () => null
    },
  })
  testApp.mount(document.createElement('div'))

  return [result, testApp]
}
