import { NavigationContainer } from '@react-navigation/native';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useAuth } from '../context/AuthContext';
import { DashboardScreen } from '../screens/DashboardScreen';
import { FlashcardsScreen } from '../screens/FlashcardsScreen';
import { HistoryScreen } from '../screens/HistoryScreen';
import { LoginScreen } from '../screens/LoginScreen';
import { RegisterScreen } from '../screens/RegisterScreen';
import { RouletteScreen } from '../screens/RouletteScreen';
import { SemestersScreen } from '../screens/SemestersScreen';
import { SubjectsScreen } from '../screens/SubjectsScreen';
import { TopicsScreen } from '../screens/TopicsScreen';
import type { AuthStackParamList } from './types';

const AuthStack = createNativeStackNavigator<AuthStackParamList>();
const Tabs = createBottomTabNavigator();

function AuthNavigator() {
  return (
    <AuthStack.Navigator>
      <AuthStack.Screen name="Login" component={LoginScreen} options={{ headerShown: false }} />
      <AuthStack.Screen name="Register" component={RegisterScreen} options={{ title: 'Create Account' }} />
    </AuthStack.Navigator>
  );
}

function MainTabs() {
  return (
    <Tabs.Navigator screenOptions={{ headerTitleAlign: 'center' }}>
      <Tabs.Screen name="Dashboard" component={DashboardScreen} />
      <Tabs.Screen name="Semesters" component={SemestersScreen} />
      <Tabs.Screen name="Subjects" component={SubjectsScreen} />
      <Tabs.Screen name="Topics" component={TopicsScreen} />
      <Tabs.Screen name="Flashcards" component={FlashcardsScreen} />
      <Tabs.Screen name="Roulette" component={RouletteScreen} />
      <Tabs.Screen name="History" component={HistoryScreen} />
    </Tabs.Navigator>
  );
}

export function AppNavigator() {
  const { user } = useAuth();

  return <NavigationContainer>{user ? <MainTabs /> : <AuthNavigator />}</NavigationContainer>;
}
